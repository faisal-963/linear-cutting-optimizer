<script setup>
import { computed, nextTick, ref } from 'vue';
import { api } from '../api';
import { auth } from '../auth';
import { percent } from '../format';
import { date, t } from '../kit/i18n';
import RemoveButton from './RemoveButton.vue';
import SignInForm from './SignInForm.vue';

/**
 * Saving the current job, and the list of saved plans. Both need an account, so without one the
 * dialog first asks for it and then carries on with what the user wanted to do.
 */
const props = defineProps({
    opened: { type: Object, default: null }, // the saved plan on screen: { id, name, cut_at }
    suggestedName: { type: String, default: '' },
    snapshot: { type: Function, required: true }, // () → the inputs of the current job
});
const emit = defineEmits(['open', 'saved', 'deleted', 'signed-out']);

const dialog = ref(null);
const mode = ref('list'); // 'list' or 'save'
const busy = ref(false);
const error = ref('');

async function show(what) {
    mode.value = what;
    error.value = '';
    name.value = props.opened?.name ?? props.suggestedName;
    if (!dialog.value.open) dialog.value.showModal();
    await enter();
}
const close = () => dialog.value.close();
defineExpose({ show });

/** What the dialog shows once the user is signed in. */
async function enter() {
    if (auth.token && mode.value === 'list') await load();

    await nextTick();
    dialog.value.querySelector('[data-first]')?.focus();
}

/** Every request goes through here: one at a time, and its error is shown in the dialog. */
async function attempt(action) {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    try {
        await action();
    } catch (e) {
        error.value = e.message;
    } finally {
        busy.value = false;
    }
}

// ---- Account (signing in: SignInForm.vue) ----
function signOut() {
    api.logout().catch(() => {}); // the token is forgotten here in any case
    auth.setToken(null);
    plans.value = null;
    emit('signed-out');
}

// ---- Saving ----
const name = ref('');
// A plan that was cut stays as it was, so changes to it can only be saved as a new plan.
const changeable = computed(() => props.opened !== null && !props.opened.cut_at);

const save = (id) =>
    attempt(async () => {
        const job = props.snapshot();
        const body = { ...job, name: name.value };
        const plan = id ? await update(id, body) : await api.savePlan(body);
        emit('saved', { id: plan.id, name: plan.name, cut_at: plan.cut_at, job });
        close();
    });

async function update(id, body) {
    try {
        return await api.updatePlan(id, body);
    } catch (e) {
        if (![403, 404].includes(e.status)) throw e;
        emit('deleted', id); // deleted elsewhere, or it belongs to another account: what is left is saving it as a new plan
        throw new Error(t('plans.gone'));
    }
}

// ---- List ----
const plans = ref(null); // null until it has been loaded
const page = ref(1);
const more = ref(false);
const deleting = ref(null); // id of the plan whose delete button was pressed once

const load = (number = 1) =>
    attempt(async () => {
        const { data, meta } = await api.plans(number);
        plans.value = number === 1 ? data : [...plans.value, ...data];
        page.value = number;
        more.value = meta.current_page < meta.last_page;
        deleting.value = null;
    });

const open = (id) =>
    attempt(async () => {
        emit('open', await api.plan(id));
        close();
    });

async function remove(id) {
    let done = false;
    await attempt(async () => {
        await api.deletePlan(id);
        done = true;
    });
    if (!done) return;
    emit('deleted', id);
    await load();
}
</script>

<template>
    <dialog ref="dialog" class="mx-auto mt-[10vh] w-[min(34rem,92vw)] rounded-xl border-t-4 border-piece bg-panel text-ink shadow-2xl backdrop:bg-black/45 print:hidden" :aria-label="t(mode === 'save' ? 'plans.save' : 'plans.title')" @mousedown.self="close">
        <div class="p-5">
            <div class="mb-3 flex items-center gap-3">
                <h2 class="me-auto text-xl font-bold">{{ t(mode === 'save' ? 'plans.save' : 'plans.title') }}</h2>
                <button v-if="auth.token" type="button" class="row-action" @click="signOut">{{ t('plans.signOut') }}</button>
                <RemoveButton class="h-9 w-9" :label="t('plans.close')" @click="close" />
            </div>

            <p v-if="error" class="mb-3 border-s-4 border-danger bg-paper px-3 py-2 text-danger" role="alert">{{ error }}</p>

            <SignInForm v-if="!auth.token" @signed-in="enter" />

            <form v-else-if="mode === 'save'" class="space-y-3" @submit.prevent="save(changeable ? opened.id : null)">
                <label class="block"><span class="font-semibold">{{ t('plans.name') }}</span><input v-model="name" data-first required maxlength="120" class="input" /></label>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn" :disabled="busy">{{ t(changeable ? 'plans.update' : 'plans.save') }}</button>
                    <button v-if="changeable" type="button" class="btn-secondary" :disabled="busy || !name.trim()" @click="save()">{{ t('plans.saveNew') }}</button>
                    <button type="button" class="row-action ms-auto" @click="show('list')">{{ t('plans.title') }}</button>
                </div>
            </form>

            <template v-else>
                <p v-if="!plans && busy" class="text-soft" role="status">{{ t('plans.loading') }}</p>
                <p v-else-if="plans && !plans.length" class="hatch p-6 text-center"><span class="hatch-label">{{ t('plans.empty') }}</span></p>
                <ul v-else-if="plans" class="max-h-[55vh] space-y-1 overflow-y-auto">
                    <li v-for="(plan, i) in plans" :key="plan.id" class="flex items-stretch gap-1">
                        <button
                            type="button"
                            :data-first="i === 0 ? '' : undefined"
                            class="min-w-0 flex-1 border-s-4 bg-paper px-3 py-2 text-start hover:border-piece"
                            :class="plan.id === opened?.id ? 'border-piece' : 'border-line'"
                            :aria-label="t('plans.open', { name: plan.name })"
                            :disabled="busy"
                            @click="open(plan.id)"
                        >
                            <span class="block truncate font-semibold">{{ plan.name }}</span>
                            <span class="block text-sm text-soft">{{ t('plan.candidate', { bars: t('plan.bars', { n: plan.new_bars_used }), waste: percent(plan.waste_percent) }) }} · {{ date(plan.created_at) }}<template v-if="plan.cut_at"> · {{ t('plans.cut') }}</template></span>
                        </button>
                        <button v-if="deleting === plan.id" type="button" class="btn-danger" :disabled="busy" @click="remove(plan.id)">{{ t('plans.confirmDelete') }}</button>
                        <RemoveButton v-else class="w-10 bg-paper" :label="t('plans.delete', { name: plan.name })" @click="deleting = plan.id" />
                    </li>
                </ul>
                <button v-if="more" type="button" class="btn-secondary mt-3 w-full" :disabled="busy" @click="load(page + 1)">{{ t('plans.more') }}</button>
            </template>
        </div>
    </dialog>
</template>
