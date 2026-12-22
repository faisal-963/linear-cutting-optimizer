<script setup>
import { t } from '../kit/i18n';

defineProps({
    label: { type: String, required: true },
    hint: { type: String, default: '' },
    suffix: { type: String, default: '' }, // millimetres unless something else is counted
    min: { type: Number, default: 0 },
    error: { type: String, default: '' },
});

const value = defineModel({ type: [Number, String] }); // an empty number input is ''
</script>

<template>
    <label class="block">
        <span class="text-sm font-semibold">{{ label }}</span>
        <span class="relative mt-0.5 block">
            <input v-model.number="value" type="number" inputmode="numeric" :min="min" class="input pe-14! tabular-nums" :class="{ wrong: error }" :aria-invalid="!!error" />
            <span class="pointer-events-none absolute inset-y-0 end-3 flex items-center text-sm text-soft">{{ suffix || t('unit.mmShort') }}</span>
        </span>
        <span v-if="error" class="mt-0.5 block text-sm text-danger">{{ error }}</span>
        <span v-else-if="hint" class="mt-0.5 block text-sm leading-snug text-soft">{{ hint }}</span>
    </label>
</template>
