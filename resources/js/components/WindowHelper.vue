<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { api } from '../api';
import { t } from '../kit/i18n';
import { prefs } from '../kit/prefs';
import Fold from './Fold.vue';
import NumberField from './NumberField.vue';

const emit = defineEmits(['add']);

const types = ref([]);
const form = reactive({ type: 'sliding_2_sash', width: 1500, height: 1200, quantity: 1, reference: 'W3' }); // the sample job has W1 and W2
const error = ref({ message: '', errors: {} });
const busy = ref(false);

const fold = ref(null);
defineExpose({ open: () => fold.value.open() });

onMounted(async () => {
    types.value = await api.windowTypes().catch(() => []);
});
watch(() => prefs.locale, () => (error.value = { message: '', errors: {} })); // it is in the other language

async function generate() {
    error.value = { message: '', errors: {} };
    busy.value = true;
    try {
        emit('add', await api.windowCutList(form));
        form.reference = nextReference(form.reference);
    } catch (e) {
        error.value = { message: e.message, errors: e.errors ?? {} };
    } finally {
        busy.value = false;
    }
}

// W1 -> W2, so adding several windows in a row keeps labels distinct.
const nextReference = (reference) => reference?.replace(/(\d+)$/, (n) => String(Number(n) + 1)) ?? reference;
</script>

<template>
    <Fold ref="fold" :title="t('window.title')" :summary="t('window.summary')">
        <!-- Lives inside the job form, so Enter must add the window here instead of calculating the plan. -->
        <div class="space-y-3" @keydown.enter.prevent="generate">
            <label class="block">
                <span class="text-sm font-semibold">{{ t('window.type') }}</span>
                <select v-model="form.type" class="input mt-0.5" @keydown.enter.stop>
                    <option v-for="{ key } in types" :key="key" :value="key">{{ t(`window.types.${key}`) }}</option>
                </select>
            </label>
            <div class="grid grid-cols-2 gap-x-4 gap-y-3">
                <NumberField v-model="form.width" :label="t('window.width')" :min="300" :error="error.errors.width?.[0]" />
                <NumberField v-model="form.height" :label="t('window.height')" :min="300" :error="error.errors.height?.[0]" />
                <NumberField v-model="form.quantity" :label="t('window.quantity')" :suffix="t('unit.pieces')" :min="1" :error="error.errors.quantity?.[0]" />
                <label class="block">
                    <span class="text-sm font-semibold">{{ t('window.reference') }}</span>
                    <input v-model="form.reference" class="input mt-0.5" :class="{ wrong: error.errors.reference }" placeholder="W1" />
                </label>
            </div>
            <p v-if="error.message && !error.errors.width && !error.errors.height && !error.errors.quantity" class="text-sm text-danger" role="alert">{{ error.message }}</p>
            <button type="button" class="btn-secondary w-full" :disabled="busy" @click="generate" @keydown.enter.stop>{{ t('window.add') }}</button>
            <p class="text-sm text-soft">{{ t('window.hint') }}</p>
        </div>
    </Fold>
</template>
