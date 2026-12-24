<script setup>
import { computed } from 'vue';
import { t } from '../kit/i18n';
import Fold from './Fold.vue';
import RemoveButton from './RemoveButton.vue';

const offcuts = defineModel({ type: Array, required: true });
const emit = defineEmits(['add-row', 'remove', 'open-stock']);
const props = defineProps({ errors: { type: Object, default: () => ({}) }, fresh: { type: Array, default: () => [] } });

const errorsOf = (offcut) => ['profile', 'length', 'quantity'].map((field) => props.errors[`${offcut.id}.${field}`]).filter(Boolean);
const wrong = (offcut, field) => ({ wrong: props.errors[`${offcut.id}.${field}`] });
const nameOf = (field, index) => t('offcuts.of', { field: t(`list.${field}`), line: index + 1 });
const pieces = computed(() => offcuts.value.reduce((sum, offcut) => sum + (Number(offcut.quantity) || 0), 0));
</script>

<template>
    <Fold :title="t('offcuts.title')" :summary="pieces ? t('offcuts.count', { n: pieces }) : t('offcuts.none')" :force="offcuts.some((offcut) => errorsOf(offcut).length)">
        <p class="mb-2 text-sm text-soft">{{ offcuts.length ? t('offcuts.hint') : t('offcuts.empty') }}</p>
        <ul class="space-y-1">
            <li v-for="(offcut, index) in offcuts" :key="offcut.id" :class="{ land: fresh.includes(offcut.id) }">
                <div class="grid grid-cols-[1fr_5.5rem_4rem_1.75rem] gap-1">
                    <input v-model="offcut.profile" list="profile-suggestions" class="input" :class="wrong(offcut, 'profile')" :aria-label="nameOf('profile', index)" :placeholder="t('list.profile')" />
                    <input v-model.number="offcut.length" type="number" inputmode="numeric" min="1" class="input num" :class="wrong(offcut, 'length')" :aria-label="nameOf('length', index)" :placeholder="t('list.length')" />
                    <input v-model.number="offcut.quantity" type="number" inputmode="numeric" min="1" class="input num" :class="wrong(offcut, 'quantity')" :aria-label="nameOf('quantity', index)" :placeholder="t('list.quantity')" />
                    <RemoveButton :label="t('offcuts.remove', { line: index + 1 })" @click="emit('remove', index)" />
                </div>
                <p v-for="message in errorsOf(offcut)" :key="message" class="text-sm text-danger">{{ message }}</p>
            </li>
        </ul>
        <div class="mt-2 flex flex-wrap gap-x-4">
            <button type="button" class="row-action" @click="emit('add-row')">+ {{ t('offcuts.add') }}</button>
            <button type="button" class="row-action" @click="emit('open-stock')">{{ t('stock.open') }}</button>
        </div>
    </Fold>
</template>
