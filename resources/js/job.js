import { computed, reactive, ref, shallowRef, watch } from 'vue';
import { api } from './api';
import { prefs } from './kit/prefs';
import { localize } from './names';
import { rowsFromClipboard } from './paste';

const STORAGE_KEY = 'cutting_job';

// Rows need a stable key for v-for while they are added and removed.
let nextId = 1;
const row = (item) => ({ id: nextId++, ...item });
const withoutId = ({ id, ...rest }) => rest; // strip the client-only key before sending
const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);

/** Everything about the current job: its inputs, the plan the server made from them, and the actions on both. */
export function useJob() {
    const settings = reactive({ stock_length: 6000, kerf: 4, end_trim: 10, min_offcut: 500 });
    const barPrice = ref(''); // only for the cost of the plan, the plan itself does not depend on it
    const items = ref([]);
    const offcuts = ref([]);
    const rows = () => ({ items: items.value.map(withoutId), offcuts: offcuts.value.map(withoutId) });

    const result = ref(null);
    const version = ref(0); // counts the plans; switching the language renames a plan but does not make a new one
    const planned = ref(null); // the inputs `result` was calculated from
    const stale = computed(() => result.value !== null && !same({ ...settings, ...rows() }, planned.value));
    const error = ref(null); // { message, fields: { 'kerf' or '<row id>.length': message } }
    const loading = ref(false);

    // ---- Calculating ----
    let latest = 0; // a late answer to an older request must not replace a newer plan

    async function run() {
        const ticket = ++latest;
        const sent = { ...settings, ...rows() };
        const ids = { items: items.value.map((item) => item.id), offcuts: offcuts.value.map((offcut) => offcut.id) };
        loading.value = true;
        try {
            const plan = await api.optimize(sent);
            if (ticket !== latest) return;
            // localize: the language may have been switched while the request was on its way.
            result.value = localize(plan);
            planned.value = localize(sent);
            version.value++;
            error.value = null;
        } catch (e) {
            if (ticket === latest) error.value = { message: e.message, fields: fieldErrors(e.errors, ids) };
        } finally {
            if (ticket === latest) loading.value = false;
        }
    }

    /** 'items.2.length' → '<id of row 2>.length', so a message stays with its row when others are removed. */
    function fieldErrors(errors = {}, ids) {
        const fields = {};
        for (const [name, [message]] of Object.entries(errors)) {
            const [list, index, field] = name.split('.');
            if (field) fields[`${ids[list][index]}.${field}`] = message;
            else if (name in settings) fields[name] = message;
        }
        return fields;
    }

    // ---- Materials: typical settings plus a sample job (config/cutting.php, GET /api/presets) ----
    const presets = ref([]);
    const presetKey = ref('');
    const preset = computed(() => presets.value.find(({ key }) => key === presetKey.value));
    const sample = ref({ items: [], offcuts: [] }); // the rows as last loaded, to tell a sample from the user's own work

    async function loadPresets() {
        error.value = null;
        try {
            presets.value = localize(await api.presets());
            if (!restore()) selectPreset(presets.value[0].key);
        } catch (e) {
            error.value = { message: e.message, fields: {} };
        }
    }

    /** The "Load sample" button. Rows the user typed can be brought back. */
    const replaceWithSample = () => replaceJob('undo.replaced', loadSample);

    /** Puts another job in place of this one. Work that is saved nowhere else can be brought back. */
    function replaceJob(text, load) {
        const before = { presetKey: presetKey.value, settings: { ...settings }, barPrice: barPrice.value, items: items.value, offcuts: offcuts.value, opened: opened.value };
        const own = items.value.length && !same(rows(), sample.value) && (!opened.value || unsaved.value);
        load();
        const loaded = snapshot();
        const bringBack = () => {
            presetKey.value = before.presetKey;
            Object.assign(settings, before.settings);
            barPrice.value = before.barPrice;
            items.value = before.items;
            offcuts.value = before.offcuts;
            opened.value = before.opened;
            run();
        };
        offerUndo(own ? { text, isValid: () => same(snapshot(), loaded), run: bringBack } : null);
    }

    function loadSample() {
        if (!preset.value) return;
        items.value = preset.value.items.map(row);
        offcuts.value = preset.value.offcuts.map(row);
        sample.value = rows();
        opened.value = null;
        run(); // a sample is known to work, so show its plan straight away
    }

    /** Settings always follow the material; the sample job is only loaded if it would not replace the user's own rows. */
    function selectPreset(key) {
        const now = rows();
        const untouched = (list) => !now[list].length || same(now[list], sample.value[list]);
        if (key !== presetKey.value) barPrice.value = ''; // another material has another price
        presetKey.value = key;
        Object.assign(settings, preset.value.settings);
        if (untouched('items') && untouched('offcuts')) loadSample();
    }

    // ---- Saved plans (PlansDialog.vue does the saving, this is what they mean for the job on screen) ----
    const snapshot = () => ({ material: presetKey.value, bar_price: barPrice.value || null, ...settings, ...rows() });
    const opened = ref(null); // the saved plan this job came from: { id, name, cut_at, job: its inputs as saved }
    const unsaved = computed(() => opened.value !== null && !same(snapshot(), opened.value.job));

    /** Shows a saved plan with the result that was stored with it, without calculating again. */
    function openPlan(plan) {
        const { id, name, cut_at, input, result: stored } = localize(plan);
        replaceJob('undo.replacedByPlan', () => {
            latest++; // forget an answer that is still on its way
            loading.value = false;
            error.value = null;
            if (presets.value.some(({ key }) => key === input.material)) presetKey.value = input.material;
            for (const field of Object.keys(settings)) settings[field] = stored.settings[field];
            barPrice.value = input.bar_price ?? '';
            // Built field by field: the database may hand back the fields of a JSON column in another order.
            items.value = input.items.map(({ profile, label, length, quantity }) => row({ profile, label: label ?? '', length, quantity }));
            offcuts.value = (input.offcuts ?? []).map(({ profile, length, quantity }) => row({ profile, length, quantity: quantity ?? 1 }));
            result.value = stored;
            planned.value = JSON.parse(JSON.stringify({ ...settings, ...rows() }));
            version.value++;
            markSaved({ id, name, cut_at, job: snapshot() });
        });
    }

    const markSaved = ({ id, name, cut_at, job }) => (opened.value = { id, name, cut_at, job: JSON.parse(JSON.stringify(job)) });
    /** Books the offcuts of the saved plan into the user's stock. */
    async function markCut() {
        try {
            const { cut_at } = await api.cutPlan(opened.value.id);
            opened.value = { ...opened.value, cut_at };
            error.value = null;
        } catch (e) {
            error.value = { message: e.message, fields: {} };
        }
    }
    /** The plan was deleted or the user signed out: the job stays on screen, but belongs to no saved plan. */
    const forgetPlan = () => (opened.value = null);

    // ---- The job stays in this browser, so a refresh or a closed tab loses nothing ----
    watch([presetKey, settings, barPrice, items, offcuts, opened], () => {
        if (presetKey.value) localStorage.setItem(STORAGE_KEY, JSON.stringify({ preset: presetKey.value, settings, barPrice: barPrice.value, ...rows(), opened: opened.value }));
    }, { deep: true });

    /** Brings back the job of the last visit. False if there is none, or its material no longer exists. */
    function restore() {
        let saved = null;
        try {
            saved = localize(JSON.parse(localStorage.getItem(STORAGE_KEY)));
        } catch {
            // Damaged data counts as no data.
        }
        const material = presets.value.find(({ key }) => key === saved?.preset);
        if (!material || !saved.items?.length) return false;

        presetKey.value = material.key;
        sample.value = { items: material.items, offcuts: material.offcuts };
        Object.assign(settings, saved.settings);
        barPrice.value = saved.barPrice ?? '';
        items.value = saved.items.map(row);
        offcuts.value = saved.offcuts.map(row);
        opened.value = saved.opened ?? null;
        run();
        return true;
    }

    // ---- Undo for whatever takes rows away ----
    const lastRemoval = shallowRef(null); // { text, isValid?, run }
    const undoable = computed(() => (lastRemoval.value && (lastRemoval.value.isValid?.() ?? true) ? lastRemoval.value : null));
    const offerUndo = (removal) => (lastRemoval.value = removal);
    function undo() {
        undoable.value?.run();
        lastRemoval.value = null;
    }

    /** `name` is 'items' or 'offcuts'. */
    function removeFrom(name, index) {
        const list = { items, offcuts }[name];
        const [removed] = list.value.splice(index, 1);
        offerUndo({ text: 'undo.removed', run: () => list.value.splice(index, 0, removed) });
    }

    // ---- Editing ----
    const fresh = ref([]); // ids of rows that were just added, for the "landing" animation
    // Profile names offered while typing: those of the chosen material plus any already in the list.
    const suggestions = computed(() => [...new Set([...(preset.value?.items ?? []), ...items.value].map((item) => item.profile).filter(Boolean))]);

    function add(list, ...added) {
        const rowsAdded = added.map(row);
        fresh.value = rowsAdded.map(({ id }) => id);
        list.value.push(...rowsAdded);
        return rowsAdded[0];
    }
    const addItem = () => add(items, { profile: items.value.at(-1)?.profile ?? suggestions.value[0] ?? '', label: '', length: null, quantity: 1 });
    const addOffcut = () => add(offcuts, { profile: suggestions.value[0] ?? '', length: null, quantity: 1 });
    /** Takes the offcuts from the user's stock that this job has a use for. */
    function useStock(stock) {
        const before = offcuts.value;
        const profiles = new Set(items.value.map((item) => item.profile.trim().toLowerCase()));
        offcuts.value = localize(stock).filter((offcut) => profiles.has(offcut.profile.toLowerCase())).map(row);
        fresh.value = offcuts.value.map(({ id }) => id);
        offerUndo({ text: 'undo.offcuts', run: () => (offcuts.value = before) });
    }
    /** Rows copied from a spreadsheet, pasted into row `index`; an empty row there is used up. Returns how many came in. */
    function pasteItems(text, index) {
        const pasted = rowsFromClipboard(text, items.value[index]?.profile || suggestions.value[0]).map(row);
        if (!pasted.length) return 0;
        const { label, length } = items.value[index];
        items.value.splice(label || length ? index + 1 : index, label || length ? 0 : 1, ...pasted);
        fresh.value = pasted.map(({ id }) => id);
        return pasted.length;
    }
    const addGenerated = (generated) => add(items, ...localize(generated));

    /** Takes another bar length and plans again; the price follows it, metre for metre. */
    function useLength(length) {
        if (barPrice.value) barPrice.value = Math.round((barPrice.value / settings.stock_length) * length * 100) / 100;
        settings.stock_length = length;
        return run();
    }

    function clear() {
        const before = { items: items.value, opened: opened.value };
        offerUndo({ text: 'undo.cleared', run: () => ((items.value = [...before.items, ...items.value]), (opened.value = before.opened)) });
        latest++; // forget an answer that is still on its way
        loading.value = false;
        items.value = [];
        opened.value = null;
        result.value = null;
        error.value = null;
    }

    watch(
        () => prefs.locale,
        () => {
            for (const data of [items, offcuts, presets, sample, result, planned, opened]) data.value = localize(data.value);
            if (error.value) presets.value.length ? run() : loadPresets(); // ask for the message in the new language
        },
    );

    return { settings, barPrice, items, offcuts, result, planned, version, stale, error, loading, presets, preset, fresh, suggestions, undoable, undo, run, loadPresets, replaceWithSample, selectPreset, addItem, addOffcut, addGenerated, pasteItems, removeFrom, clear, useLength, snapshot, opened, unsaved, openPlan, markSaved, markCut, useStock, forgetPlan };
}
