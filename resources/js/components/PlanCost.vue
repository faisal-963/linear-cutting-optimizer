<script setup>
import { computed } from 'vue';
import { money, t } from '../kit/i18n';

/** What the new bars of a plan cost, and how much of that money is waste. */
const props = defineProps({ result: { type: Object, required: true } });
const price = defineModel({ type: [Number, String], default: '' }); // price of one new bar; '' while it is not known

const bars = computed(() => props.result.summary.new_bars_used * price.value);
// Offcuts from stock cost nothing here, so their waste does not either.
const waste = computed(() => {
    const newBars = props.result.profiles.flatMap(({ bars }) => bars).filter((bar) => bar.source === 'new_bar');
    const wasted = newBars.reduce((sum, bar) => sum + bar.waste_mm, 0);
    return (wasted / props.result.settings.stock_length) * price.value;
});
</script>

<template>
    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 bg-panel px-4 py-2" :class="{ 'print:hidden': !price }">
        <label class="flex items-center gap-2">
            <span class="text-sm font-semibold">{{ t('cost.price') }}</span>
            <input v-model.number="price" type="number" min="0" step="any" inputmode="decimal" class="input num w-28!" />
        </label>
        <template v-if="price">
            <p>{{ t('cost.bars') }}: <strong class="tabular-nums">{{ money(bars) }}</strong></p>
            <p>{{ t('cost.waste') }}: <strong class="tabular-nums">{{ money(waste) }}</strong></p>
        </template>
        <p v-else class="text-sm text-soft">{{ t('cost.hint') }}</p>
    </div>
</template>
