<script setup>
import { computed } from 'vue';
import { mm } from '../format';
import { t } from '../kit/i18n';
import Fold from './Fold.vue';
import NumberField from './NumberField.vue';

const settings = defineModel({ type: Object, required: true });
const props = defineProps({ errors: { type: Object, default: () => ({}) } });

const names = ['stock_length', 'kerf', 'end_trim', 'min_offcut'];
const wrong = computed(() => names.some((name) => props.errors[name]));
</script>

<template>
    <Fold :title="t('settings.title')" :summary="t('settings.summary', { stock: mm(settings.stock_length), kerf: mm(settings.kerf) })" :force="wrong">
        <div class="grid grid-cols-2 gap-x-4 gap-y-3">
            <NumberField
                v-for="name in names"
                :key="name"
                v-model="settings[name]"
                :label="t(`settings.${name}`)"
                :hint="t(`settings.${name}Hint`)"
                :min="name === 'stock_length' ? 500 : 0"
                :error="errors[name]"
            />
        </div>
    </Fold>
</template>
