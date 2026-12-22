<script setup>
import { t } from '../kit/i18n';

// One bar cut into the materials on offer. The parent decides what choosing a material does.
defineProps({
    presets: { type: Array, required: true },
    selected: { type: String, default: '' },
});
const emit = defineEmits(['select']);
</script>

<template>
    <section>
        <h2 class="mb-2 flex items-center gap-2.5 text-lg font-bold"><span class="step">1</span>{{ t('material.title') }}</h2>
        <div class="grid grid-cols-2 gap-1 lg:grid-cols-4" role="group" :aria-label="t('material.title')">
            <button
                v-for="{ key } in presets"
                :key="key"
                type="button"
                class="px-4 py-3 text-start transition"
                :class="key === selected ? 'bg-piece text-on-piece' : 'bg-panel hover:-translate-y-0.5'"
                :aria-pressed="key === selected"
                @click="emit('select', key)"
            >
                <span class="block font-semibold">{{ t(`material.${key}.label`) }}</span>
                <span class="block text-sm" :class="key === selected ? 'opacity-90' : 'text-soft'">{{ t(`material.${key}.description`) }}</span>
            </button>
        </div>
    </section>
</template>
