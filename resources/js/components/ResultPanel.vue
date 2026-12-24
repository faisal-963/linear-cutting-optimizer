<script setup>
import { computed, ref } from 'vue';
import { mm, percent } from '../format';
import { date, t } from '../kit/i18n';
import BrandMark from '../kit/BrandMark.vue';
import PieceStats from '../kit/PieceStats.vue';
import LengthComparison from './LengthComparison.vue';
import PlanCost from './PlanCost.vue';
import ProfilePlan from './ProfilePlan.vue';

const props = defineProps({
    job: { type: Object, default: null }, // the inputs `result` was calculated from
    result: { type: Object, default: null },
    version: { type: Number, default: 0 }, // changes with every new plan, so its bars are drawn afresh
    stale: Boolean, // the inputs changed after this plan was calculated
    error: { type: Object, default: null },
    material: { type: String, default: '' },
    savedAs: { type: String, default: '' }, // name of the saved plan this one came from
    unsaved: Boolean, // it was changed since
    cut: Boolean, // it was cut, and its offcuts are in the stock
});
const barPrice = defineModel('barPrice', { type: [Number, String], default: '' });
const emit = defineEmits(['run', 'save', 'cut', 'print', 'export', 'labels', 'use-length']);

const stats = computed(() => {
    const { waste_percent, waste_mm, new_bars_used, offcuts_used, reusable_offcuts } = props.result.summary;
    const kept = reusable_offcuts.reduce((sum, length) => sum + length, 0);
    return [
        { label: t('plan.waste'), value: percent(waste_percent), note: t('plan.wasteNote', { length: mm(waste_mm) }) },
        { label: t('plan.newBars'), value: new_bars_used, note: t('plan.newBarsNote', { length: mm(props.result.settings.stock_length) }) },
        { label: t('plan.fromStock'), value: offcuts_used, note: t('plan.fromStockNote') },
        { label: t('plan.reusable'), value: reusable_offcuts.length, note: kept ? t('plan.reusableNote', { length: mm(kept) }) : t('plan.reusableNone') },
    ];
});

const settings = computed(() => {
    const { stock_length, kerf, end_trim, min_offcut } = props.result.settings;
    return t('plan.settings', { stock: mm(stock_length), kerf: mm(kerf), trim: mm(end_trim), offcut: mm(min_offcut) });
});

// Every bar in the plan uses one scale, so a short offcut from stock is also drawn short.
const longest = computed(() => Math.max(...props.result.profiles.flatMap(({ bars }) => bars.map((bar) => bar.stock_length))));

const tipRead = ref(localStorage.getItem('tip-read') === '1');
function dismissTip() {
    tipRead.value = true;
    localStorage.setItem('tip-read', '1');
}
</script>

<template>
    <section class="min-w-0 scroll-mt-4">
        <!-- Heads the printed cutting sheet -->
        <div v-if="result" class="mb-4 hidden items-center gap-3 border-b-2 border-ink pb-3 print:flex">
            <BrandMark class="h-8 text-piece" />
            <div class="me-auto">
                <p class="text-xl leading-tight font-bold">{{ t('plan.title') }}</p>
                <p v-if="savedAs && !unsaved" class="font-semibold">{{ savedAs }}</p>
                <p>{{ material && t(`material.${material}.label`) }}</p>
            </div>
            <div class="text-end">
                <p>{{ t('app.name') }}</p>
                <p>{{ date(new Date()) }}</p>
            </div>
        </div>

        <div class="mb-2 flex flex-wrap items-center gap-x-2.5 print:hidden">
            <h2 class="flex items-center gap-2.5 text-lg font-bold"><span class="step">3</span>{{ t('plan.title') }}</h2>
            <p class="me-auto min-w-0 truncate text-sm text-soft" role="status">{{ savedAs && t(unsaved ? 'plans.changed' : 'plans.savedAs', { name: savedAs }) }}</p>
            <button v-if="result" type="button" class="row-action disabled:opacity-50" :disabled="stale" @click="emit('save')">{{ t('plans.saveShort') }}</button>
            <button v-if="result" type="button" class="row-action disabled:opacity-50" :disabled="stale" @click="emit('print')">{{ t('plan.print') }}</button>
            <button v-if="result" type="button" class="row-action disabled:opacity-50" :disabled="stale" @click="emit('labels')">{{ t('labels.open') }}</button>
            <button v-if="result" type="button" class="row-action disabled:opacity-50" :disabled="stale" @click="emit('export')">Excel</button>
        </div>

        <div v-if="error" class="mb-1 flex flex-wrap items-center gap-3 border-s-4 border-danger bg-panel px-4 py-3 print:hidden" role="alert">
            <div class="me-auto">
                <p class="font-semibold text-danger">{{ t('plan.failed') }}</p>
                <!-- Messages about one field are shown at that field. -->
                <p>{{ Object.keys(error.fields).length ? t('plan.checkFields') : error.message }}</p>
            </div>
            <button type="button" class="btn-secondary" @click="emit('run')">{{ t('errors.retry') }}</button>
        </div>
        <div v-else-if="stale" class="hatch mb-1 flex flex-wrap items-center gap-3 px-4 py-3" role="status">
            <p class="hatch-label me-auto">{{ t('plan.stale') }}</p>
            <button type="button" class="btn-secondary print:hidden" @click="emit('run')">{{ t('run.action') }}</button>
        </div>

        <div v-if="result" class="space-y-1 transition-opacity" :class="{ 'opacity-70': stale }">
            <PieceStats :stats="stats" />
            <PlanCost v-model="barPrice" :result="result" />
            <LengthComparison v-if="!stale" :key="version" :job="job" :price="barPrice" @use="(length) => emit('use-length', length)" />

            <!-- Only a saved plan can be booked: the stock must fit a plan that can be looked up later. -->
            <div v-if="savedAs && !unsaved && !stale" class="flex flex-wrap items-center gap-3 bg-panel px-4 py-2 print:hidden" role="status">
                <p class="me-auto">{{ t(cut ? 'plan.isCut' : 'plan.cutHint') }}</p>
                <button v-if="!cut" type="button" class="btn-secondary" @click="emit('cut')">{{ t('plan.cut') }}</button>
            </div>

            <div class="flex flex-wrap gap-x-5 gap-y-1 bg-panel px-4 py-2 text-sm" :aria-label="t('legend.title')" role="group">
                <span class="flex items-center gap-2"><span class="pieces gap-[3px]! bg-panel" aria-hidden="true"><i class="h-4 w-2.5 bg-piece"></i><i class="h-4 w-2.5 bg-piece"></i></span>{{ t('legend.kerf') }}</span>
                <span class="flex items-center gap-2"><i class="trim h-4 w-1" aria-hidden="true"></i>{{ t('legend.trim') }}</span>
                <span class="flex items-center gap-2"><i class="hatch keep h-4 w-8" aria-hidden="true"></i>{{ t('legend.reusable') }}</span>
                <span class="flex items-center gap-2"><i class="scrap h-4 w-8" aria-hidden="true"></i>{{ t('legend.scrap') }}</span>
                <span class="hidden text-soft print:inline">{{ settings }}</span>
            </div>

            <div v-if="!tipRead" class="flex items-center gap-3 border-s-4 border-piece bg-panel px-4 py-2 text-sm print:hidden">
                <p class="me-auto">{{ t('plan.tip') }}</p>
                <button type="button" class="row-action shrink-0" @click="dismissTip">{{ t('plan.dismiss') }}</button>
            </div>

            <ProfilePlan v-for="(profile, i) in result.profiles" :id="`profile-${i}`" :key="`${version}-${i}`" :profile="profile" :longest="longest" />
        </div>

        <div v-else-if="!error" class="hatch grid min-h-72 place-items-center p-6 text-center">
            <p class="hatch-label max-w-md">{{ t('plan.empty') }}</p>
        </div>
    </section>
</template>
