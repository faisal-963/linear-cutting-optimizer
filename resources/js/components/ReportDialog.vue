<script setup>
import { computed, ref } from 'vue';
import { api } from '../api';
import { auth } from '../auth';
import { downloadCsv } from '../csv';
import { metres, percent } from '../format';
import { date, number, t } from '../kit/i18n';
import PieceBar from '../kit/PieceBar.vue';
import PieceStats from '../kit/PieceStats.vue';
import RemoveButton from './RemoveButton.vue';
import SignInForm from './SignInForm.vue';

/** What was cut in the last months, how much of it was waste, and where the waste comes from. */
const dialog = ref(null);
const report = ref(null); // null until it has been loaded
const error = ref('');

function show() {
    dialog.value.showModal();
    if (auth.token) load();
}
const close = () => dialog.value.close();
defineExpose({ show });

async function load() {
    error.value = '';
    try {
        report.value = await api.report();
    } catch (e) {
        error.value = e.message;
    }
}

const stats = computed(() => {
    const { waste_percent, waste_mm, new_bars, plans, offcuts_used, bars_saved, pieces, pieces_mm } = report.value.total;
    return [
        { label: t('plan.waste'), value: percent(waste_percent), note: metres(waste_mm) },
        { label: t('plan.newBars'), value: number(new_bars), note: t('report.plans', { n: plans }) },
        { label: t('report.saved'), value: number(bars_saved), note: t('report.savedNote', { n: offcuts_used }) },
        { label: t('report.pieces'), value: number(pieces), note: metres(pieces_mm) },
    ];
});

const mostUsed = computed(() => Math.max(...report.value.months.map((month) => month.stock_mm), 1)); // never 0: it divides
const height = (length) => ({ height: `${(length / mostUsed.value) * 100}%` });
const monthName = (month) => date(`${month}-01`, { month: 'short' });

const mostWaste = computed(() => Math.max(...report.value.profiles.map((profile) => profile.waste_mm), 1));

const exportProfiles = () =>
    downloadCsv(
        t('report.title'),
        [t('list.profile'), t('report.pieces'), t('plan.newBars'), t('plan.fromStock'), t('report.used'), t('plan.waste'), '%'],
        report.value.profiles.map((row) => [row.profile, row.pieces, row.new_bars, row.offcuts_used, row.stock_mm, row.waste_mm, row.waste_percent]),
    );
</script>

<template>
    <dialog ref="dialog" class="mx-auto mt-[6vh] w-[min(56rem,94vw)] rounded-xl border-t-4 border-piece bg-panel text-ink shadow-2xl backdrop:bg-black/45 print:hidden" :aria-label="t('report.title')" @mousedown.self="close">
        <div class="p-5">
            <div class="mb-3 flex items-center gap-3">
                <h2 class="me-auto text-xl font-bold">{{ t('report.title') }}</h2>
                <button v-if="auth.token && report?.profiles.length" type="button" class="row-action" @click="exportProfiles">Excel</button>
                <RemoveButton class="h-9 w-9" :label="t('plans.close')" @click="close" />
            </div>

            <SignInForm v-if="!auth.token" @signed-in="load" />
            <div v-else-if="error" role="alert">
                <p class="mb-3 text-danger">{{ error }}</p>
                <button type="button" class="btn-secondary" @click="load">{{ t('errors.retry') }}</button>
            </div>
            <p v-else-if="!report" class="text-soft" role="status">{{ t('plans.loading') }}</p>
            <p v-else-if="!report.total.plans" class="hatch p-6 text-center"><span class="hatch-label">{{ t('report.empty') }}</span></p>

            <template v-else>
                <p class="mb-3 text-soft">{{ t('report.hint') }}</p>
                <PieceStats :stats="stats" class="[&>.bg-panel]:bg-paper" />

                <div class="mt-6 grid gap-6 md:grid-cols-2">
                    <section>
                        <h3 class="mb-2 font-semibold">{{ t('report.byMonth') }}</h3>
                        <div class="flex gap-2">
                            <div v-for="month in report.months" :key="month.month" class="min-w-0 flex-1 text-center text-sm">
                                <p class="font-semibold tabular-nums">{{ month.stock_mm ? percent(month.waste_percent) : '–' }}</p>
                                <!-- the top of each column is what was wasted -->
                                <div class="mt-1 flex h-36 flex-col justify-end border-b border-soft" aria-hidden="true">
                                    <span class="scrap" :style="height(month.waste_mm)"></span>
                                    <span class="bg-piece" :style="height(month.stock_mm - month.waste_mm)"></span>
                                </div>
                                <p class="mt-1 truncate">{{ monthName(month.month) }}</p>
                                <p class="text-soft">{{ metres(month.stock_mm) }}</p>
                            </div>
                        </div>
                    </section>

                    <section>
                        <h3 class="mb-2 font-semibold">{{ t('report.byProfile') }}</h3>
                        <ul class="space-y-3">
                            <li v-for="row in report.profiles" :key="row.profile">
                                <p class="flex flex-wrap justify-between gap-x-3">
                                    <span class="font-semibold">{{ row.profile }}</span>
                                    <span class="text-sm text-soft">{{ t('report.row', { waste: metres(row.waste_mm), percent: percent(row.waste_percent), bars: t('plan.bars', { n: row.new_bars }) }) }}</span>
                                </p>
                                <PieceBar :percent="(row.waste_mm / mostWaste) * 100" class="mt-1 h-3!" />
                            </li>
                        </ul>
                    </section>
                </div>
            </template>
        </div>
    </dialog>
</template>
