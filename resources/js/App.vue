<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watchEffect } from 'vue';
import CutListTable from './components/CutListTable.vue';
import MaterialPicker from './components/MaterialPicker.vue';
import OffcutStockDialog from './components/OffcutStockDialog.vue';
import OffcutTable from './components/OffcutTable.vue';
import PieceLabels from './components/PieceLabels.vue';
import PlansDialog from './components/PlansDialog.vue';
import ReportDialog from './components/ReportDialog.vue';
import ResultPanel from './components/ResultPanel.vue';
import SettingsPanel from './components/SettingsPanel.vue';
import WindowHelper from './components/WindowHelper.vue';
import { downloadCsv } from './csv';
import { percent } from './format';
import { useJob } from './job';
import BrandMark from './kit/BrandMark.vue';
import PrefsSwitch from './kit/PrefsSwitch.vue';
import QuickFinder from './kit/QuickFinder.vue';
import { date, t } from './kit/i18n';
import { pieceKey, pieceKinds } from './pieces';

/**
 * One page, three steps: material → cut list → plan. On a wide screen the plan sits next to the
 * list; on a phone it follows it, and the bar at the bottom of the list always leads there.
 */
const job = useJob();
const { settings, barPrice, items, offcuts, result, planned, version, stale, error, loading, presets, preset, fresh, suggestions, undoable, undo, run, replaceWithSample, selectPreset, clear, opened, unsaved } = job;
onMounted(job.loadPresets);

watchEffect(() => (document.title = t('app.name')));

const finder = ref(null);
const plan = ref(null);
const helper = ref(null);
const plans = ref(null);
const stock = ref(null);
const report = ref(null);
const labels = ref(false); // the sheet of piece labels is shown instead of the job
const fields = computed(() => error.value?.fields ?? {});

/** Which piece of the plan each cut-list row became: { 'profile|label|length': { mark, style } }. */
const marks = computed(() => {
    const byRow = {};
    for (const profile of result.value?.profiles ?? []) {
        for (const kind of pieceKinds(profile)) byRow[`${profile.profile.toLowerCase()}|${kind.key}`] = kind;
    }
    return byRow;
});
// The same fallback as on the server: a piece without a name is called after its profile.
const markOf = (item) => marks.value[`${item.profile.trim().toLowerCase()}|${pieceKey(item.label?.trim() || item.profile.trim(), item.length)}`];

// Beside a long plan the form scrolls until its end is in view and then stays. CSS can do that once it knows the height.
const form = ref(null);
const formHeight = ref(0);
const observer = new ResizeObserver(() => (formHeight.value = form.value.offsetHeight));
onMounted(() => observer.observe(form.value));
onBeforeUnmount(() => observer.disconnect());

const show = (element) => element?.scrollIntoView();

/** After pressing the button on a phone the plan is far below the list, so go there. */
async function calculate() {
    await run();
    await nextTick();
    if (plan.value.$el.getBoundingClientRect().top > window.innerHeight * 0.6) show(plan.value.$el);
}

async function addLine() {
    const { id } = job.addItem();
    await nextTick();
    document.getElementById(`item-${id}`)?.focus();
}

/** Offered as the name of a new plan, so that saving can be a single press. */
const suggestedName = computed(() => (preset.value ? `${t(`material.${preset.value.key}.label`)}, ${date(new Date())}` : ''));

function openPlan(saved) {
    job.openPlan(saved);
    show(plan.value.$el);
}

/** One line per cut, in the order of the saw. */
function exportPlan() {
    const lines = result.value.profiles.flatMap(({ profile, bars }) =>
        bars.flatMap((bar, index) => bar.cuts.map((cut) => [profile, index + 1, bar.stock_length, cut.label, cut.length, cut.position])),
    );
    downloadCsv(t('plan.title'), [t('list.profile'), t('export.bar'), t('settings.stock_length'), t('list.name'), t('list.length'), t('export.from')], lines);
}

async function printPlan() {
    await nextTick();
    window.print();
}

const commands = computed(() => {
    const action = (label, runIt) => ({ label, hint: t('finder.action'), run: runIt });
    const list = [
        action(t('list.add'), addLine),
        action(t('run.action'), calculate),
        action(t('list.sample'), replaceWithSample),
        action(t('list.clear'), clear),
        action(t('plans.title'), () => plans.value.show('list')),
        action(t('stock.title'), () => stock.value.show()),
        action(t('report.title'), () => report.value.show()),
        ...presets.value.map(({ key }) => ({ label: t('material.choose', { name: t(`material.${key}.label`) }), hint: t('finder.material'), run: () => selectPreset(key) })),
    ];
    if (preset.value?.window_helper) list.push(action(t('finder.window'), () => helper.value.open()));
    if (result.value) {
        const hint = t('finder.plan');
        list.push({ label: t('finder.goPlan'), hint, run: () => show(plan.value.$el) });
        result.value.profiles.forEach(({ profile }, i) => list.push({ label: t('finder.goProfile', { name: profile }), hint, run: () => show(document.getElementById(`profile-${i}`)) }));
        if (!stale.value) list.push({ label: t('plans.save'), hint, run: () => plans.value.show('save') }, { label: t('finder.print'), hint, run: printPlan }, { label: t('labels.title'), hint, run: () => (labels.value = true) }, { label: t('finder.export'), hint, run: exportPlan });
    }
    return list;
});
</script>

<template>
    <div class="mx-auto max-w-[120rem]">
        <a href="#plan" class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-50 focus:bg-panel focus:px-4 focus:py-2">{{ t('kit.skip') }}</a>

        <header class="flex flex-wrap items-center gap-x-5 gap-y-3 border-b border-line bg-panel px-4 py-3 sm:px-6 print:hidden">
            <div class="me-auto flex items-center gap-3 max-sm:basis-full">
                <BrandMark class="h-9 text-piece" />
                <div>
                    <h1 class="text-xl leading-tight font-bold">{{ t('app.name') }}</h1>
                    <p class="text-sm text-soft">{{ t('app.tagline') }}</p>
                </div>
            </div>
            <button type="button" class="flex flex-1 items-center justify-between gap-3 rounded-md border border-line px-3 py-1.5 text-soft hover:border-act hover:text-ink sm:max-w-56" @click="finder.open()">
                {{ t('kit.find') }}
                <kbd dir="ltr" class="hidden border border-line px-1.5 font-mono text-xs sm:block">Ctrl K</kbd>
            </button>
            <button type="button" class="rounded-md border border-line px-3 py-1.5 font-semibold hover:border-act hover:text-act" @click="plans.show('list')">{{ t('plans.title') }}</button>
            <button type="button" class="rounded-md border border-line px-3 py-1.5 font-semibold hover:border-act hover:text-act" @click="report.show()">{{ t('report.open') }}</button>
            <PrefsSwitch class="max-sm:flex-1" />
        </header>

        <main v-if="labels && result" class="px-4 py-6 sm:px-6 print:p-0">
            <PieceLabels :result="result" :name="unsaved ? '' : opened?.name" @print="printPlan" @close="labels = false" />
        </main>
        <main v-show="!labels || !result" class="space-y-6 px-4 py-6 sm:px-6">
            <MaterialPicker v-if="presets.length" :presets="presets" :selected="preset?.key" class="print:hidden" @select="selectPreset" />

            <div class="grid items-start gap-6 lg:grid-cols-[minmax(25rem,2fr)_3fr] print:block">
                <!-- One form, so Enter in any field calculates the plan. The server validates, hence novalidate. -->
                <form ref="form" novalidate class="min-w-0 lg:sticky lg:top-[min(1rem,calc(100vh-var(--height)))] print:hidden" :style="{ '--height': `${formHeight}px` }" @submit.prevent="calculate">
                    <CutListTable
                        v-model="items"
                        :suggestions="suggestions"
                        :errors="fields"
                        :mark-of="markOf"
                        :fresh="fresh"
                        @add-row="addLine"
                        @load-sample="replaceWithSample"
                        @remove="(index) => job.removeFrom('items', index)"
                        :paste="job.pasteItems"
                        @clear="clear"
                    />

                    <div class="mt-1 space-y-1">
                        <SettingsPanel v-model="settings" :errors="fields" />
                        <OffcutTable v-model="offcuts" :errors="fields" :fresh="fresh" @add-row="job.addOffcut" @remove="(index) => job.removeFrom('offcuts', index)" @open-stock="stock.show()" />
                        <WindowHelper v-if="preset?.window_helper" ref="helper" @add="job.addGenerated" />
                    </div>

                    <!-- Stays in sight while the list is edited: what the plan's state is, and the one main action. -->
                    <div class="sticky bottom-0 z-10 mt-1 flex flex-wrap items-center gap-3 border-t-4 border-piece bg-panel px-4 py-3 shadow-[0_-10px_20px_-16px] shadow-ink/60">
                        <p v-if="undoable" class="flex basis-full items-center justify-between gap-3 text-sm" role="status">
                            {{ t(undoable.text) }}
                            <button type="button" class="row-action" @click="undo">{{ t('undo.action') }}</button>
                        </p>
                        <p class="me-auto min-w-0 flex-1 text-sm" role="status">
                            <span class="block font-semibold">{{ !result ? t('run.none') : stale ? t('run.stale') : t('run.current') }}</span>
                            <a v-if="result" href="#plan" class="me-2 font-semibold text-act underline-offset-4 hover:underline lg:hidden">{{ t('run.show') }}</a>
                            <span v-if="result" class="text-soft">{{ t('plan.candidate', { bars: t('plan.bars', { n: result.summary.new_bars_used }), waste: percent(result.summary.waste_percent) }) }}</span>
                        </p>
                        <button type="submit" class="btn shrink-0" :disabled="loading || !items.length">{{ loading ? t('run.busy') : t('run.action') }}</button>
                    </div>
                </form>

                <ResultPanel id="plan" ref="plan" v-model:bar-price="barPrice" :job="planned" :result="result" :version="version" :stale="stale" :error="error" :material="preset?.key" :saved-as="opened?.name" :unsaved="unsaved" :cut="Boolean(opened?.cut_at)" @run="presets.length ? calculate() : job.loadPresets()" @save="plans.show('save')" @print="printPlan" @export="exportPlan" @labels="labels = true" @use-length="job.useLength" @cut="job.markCut()" />
            </div>
        </main>

        <footer class="px-4 pb-8 text-sm text-soft sm:px-6 print:hidden">{{ t('app.footer') }}</footer>

        <QuickFinder ref="finder" :commands="commands" />
        <OffcutStockDialog ref="stock" :suggestions="suggestions" @use="job.useStock" />
        <ReportDialog ref="report" />
        <PlansDialog
            ref="plans"
            :opened="opened"
            :suggested-name="suggestedName"
            :snapshot="job.snapshot"
            @open="openPlan"
            @saved="job.markSaved"
            @deleted="(id) => id === opened?.id && job.forgetPlan()"
            @signed-out="job.forgetPlan"
        />
    </div>
</template>
