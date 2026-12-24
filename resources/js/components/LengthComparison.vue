<script setup>
import { computed, ref } from 'vue';
import { api } from '../api';
import { metres, percent } from '../format';
import { money, t } from '../kit/i18n';
import Fold from './Fold.vue';

/** "Which bar length is cheaper?": the same job on every length the suppliers sell, best first. */
const props = defineProps({
    job: { type: Object, required: true }, // the inputs the plan on screen was made from
    price: { type: [Number, String], default: '' }, // of one bar of the current length; other lengths are priced by the metre
});
const emit = defineEmits(['use']);

const rows = ref(null);
const error = ref('');

async function compare() {
    error.value = '';
    try {
        rows.value = await api.compareLengths(props.job);
    } catch (e) {
        error.value = e.message;
    }
}

const current = computed(() => rows.value.find((row) => row.stock_length === props.job.stock_length));
const most = computed(() => Math.max(...rows.value.map((row) => row.pieces_mm + row.reusable_mm + row.waste_mm))); // the longest drawing
const width = (length) => ({ width: `${(length / most.value) * 100}%` });
const cost = (row) => (row.bought_mm / props.job.stock_length) * props.price;

/** What changing to the best length saves. */
const verdict = computed(() => {
    const [best] = rows.value;
    const saved = current.value.bought_mm - best.bought_mm;
    if (best === current.value || saved === 0) return t('compare.already');
    return t('compare.better', { length: metres(best.stock_length), saved: props.price ? `${metres(saved)} (${money(cost(current.value) - cost(best))})` : metres(saved) });
});
</script>

<template>
    <Fold :title="t('compare.title')" :summary="t('compare.summary')" class="print:hidden" @toggle="$event.target.open && !rows && compare()">
        <p v-if="error" class="text-danger" role="alert">{{ error }}</p>
        <p v-else-if="!rows" class="text-soft" role="status">{{ t('plans.loading') }}</p>
        <template v-else>
            <p class="mb-3 font-semibold" role="status">{{ verdict }}</p>
            <ol class="space-y-3">
                <li v-for="(row, i) in rows" :key="row.stock_length" class="border-s-4 ps-3" :class="i === 0 ? 'border-piece' : 'border-line'">
                    <div class="flex flex-wrap items-baseline gap-x-4">
                        <strong class="text-lg tabular-nums">{{ metres(row.stock_length) }}</strong>
                        <span class="me-auto text-sm text-soft">
                            {{ t('compare.row', { bars: t('plan.bars', { n: row.new_bars }), bought: metres(row.bought_mm), waste: percent(row.waste_percent) }) }}
                            <template v-if="price"> · <strong class="text-ink tabular-nums">{{ money(cost(row)) }}</strong></template>
                        </span>
                        <span v-if="row === current" class="text-sm font-semibold">{{ t('compare.current') }}</span>
                        <button v-else type="button" class="row-action" @click="emit('use', row.stock_length)">{{ t('compare.use') }}</button>
                    </div>
                    <div class="mt-1 flex h-4" aria-hidden="true">
                        <span class="bg-piece" :style="width(row.pieces_mm)"></span>
                        <span class="hatch keep" :style="width(row.reusable_mm)"></span>
                        <span class="scrap" :style="width(row.waste_mm)"></span>
                    </div>
                </li>
            </ol>
            <p class="mt-3 text-sm text-soft">{{ t(price ? 'compare.priceHint' : 'compare.hint') }}</p>
        </template>
    </Fold>
</template>
