<script setup>
import { ref } from 'vue';
import { api } from '../api';
import { auth } from '../auth';
import { t } from '../kit/i18n';
import RemoveButton from './RemoveButton.vue';
import SignInForm from './SignInForm.vue';

/** The offcuts on the user's shelf: edit them here, or bring them into the current job. */
defineProps({ suggestions: { type: Array, default: () => [] } });
const emit = defineEmits(['use']);

const dialog = ref(null);
const rows = ref(null); // null until they have been loaded
const busy = ref(false);
const error = ref('');

// Rows need a key of their own for v-for while they are added and removed.
let nextKey = 1;
const withKeys = (list) => list.map((offcut) => ({ key: nextKey++, ...offcut }));

function show() {
    error.value = '';
    dialog.value.showModal();
    if (auth.token) load();
}
const close = () => dialog.value.close();
defineExpose({ show });

/** One request at a time; its error is shown in the dialog. Returns whether it worked. */
async function attempt(action) {
    busy.value = true;
    error.value = '';
    try {
        await action();
        return true;
    } catch (e) {
        error.value = e.message;
        return false;
    } finally {
        busy.value = false;
    }
}

function load() {
    rows.value = null;
    return attempt(async () => (rows.value = withKeys(await api.offcuts())));
}

const save = () =>
    attempt(async () => {
        rows.value = withKeys(await api.saveOffcuts(rows.value.map(({ profile, length, quantity }) => ({ profile, length, quantity }))));
    });

async function saveAndClose() {
    if (await save()) close();
}

async function saveAndUse() {
    if (!(await save())) return;
    emit('use', rows.value.map(({ profile, length, quantity }) => ({ profile, length, quantity })));
    close();
}

const add = () => rows.value.push({ key: nextKey++, profile: '', length: null, quantity: 1 });
</script>

<template>
    <dialog ref="dialog" class="mx-auto mt-[10vh] w-[min(34rem,92vw)] rounded-xl border-t-4 border-piece bg-panel text-ink shadow-2xl backdrop:bg-black/45 print:hidden" :aria-label="t('stock.title')" @mousedown.self="close">
        <div class="p-5">
            <div class="mb-3 flex items-center gap-3">
                <h2 class="me-auto text-xl font-bold">{{ t('stock.title') }}</h2>
                <RemoveButton class="h-9 w-9" :label="t('plans.close')" @click="close" />
            </div>

            <SignInForm v-if="!auth.token" @signed-in="load" />

            <template v-else>
                <p v-if="error" class="mb-3 border-s-4 border-danger bg-paper px-3 py-2 text-danger" role="alert">{{ error }}</p>
                <p v-if="!rows && busy" class="text-soft" role="status">{{ t('plans.loading') }}</p>
                <button v-else-if="!rows" type="button" class="btn-secondary" @click="load">{{ t('errors.retry') }}</button>

                <form v-else @submit.prevent="saveAndClose">
                    <p class="mb-3 text-soft">{{ t(rows.length ? 'stock.hint' : 'stock.empty') }}</p>
                    <datalist id="stock-profiles"><option v-for="name in suggestions" :key="name" :value="name" /></datalist>
                    <ul class="max-h-[45vh] space-y-1 overflow-y-auto">
                        <li v-for="(offcut, index) in rows" :key="offcut.key" class="grid grid-cols-[1fr_6rem_4.5rem_1.75rem] gap-1">
                            <input v-model="offcut.profile" list="stock-profiles" required maxlength="50" class="input" :placeholder="t('list.profile')" :aria-label="t('offcuts.of', { field: t('list.profile'), line: index + 1 })" />
                            <input v-model.number="offcut.length" type="number" required min="1" class="input num" :placeholder="t('list.length')" :aria-label="t('offcuts.of', { field: t('list.length'), line: index + 1 })" />
                            <input v-model.number="offcut.quantity" type="number" required min="1" class="input num" :placeholder="t('list.quantity')" :aria-label="t('offcuts.of', { field: t('list.quantity'), line: index + 1 })" />
                            <RemoveButton :label="t('offcuts.remove', { line: index + 1 })" @click="rows.splice(index, 1)" />
                        </li>
                    </ul>
                    <button type="button" class="row-action mt-2" @click="add">+ {{ t('offcuts.add') }}</button>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="submit" class="btn" :disabled="busy">{{ t('stock.save') }}</button>
                        <button v-if="rows.length" type="button" class="btn-secondary" :disabled="busy" @click="$event.target.form.reportValidity() && saveAndUse()">{{ t('stock.use') }}</button>
                    </div>
                </form>
            </template>
        </div>
    </dialog>
</template>
