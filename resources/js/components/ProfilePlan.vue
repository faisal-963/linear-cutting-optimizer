<script setup>
import { computed, ref } from 'vue';
import { mm, percent } from '../format';
import { t } from '../kit/i18n';
import { pieceKinds } from '../pieces';
import BarRow from './BarRow.vue';

/** One profile: how the methods compared, how close the plan is to the best possible, what to cut, and its bars. */
const props = defineProps({ profile: { type: Object, required: true }, longest: { type: Number, required: true } });

const kinds = computed(() => pieceKinds(props.profile));
// How many bars a better plan could still save. Plans saved before this was calculated do not have it.
const possibleSaving = computed(() => (props.profile.fewest_bars === undefined ? null : props.profile.summary.new_bars_used - props.profile.fewest_bars));
const highlighted = ref(null); // the kind pointed at in the legend; the bars fade all others
</script>

<template>
    <section class="profile-plan scroll-mt-4 bg-panel p-4">
        <div class="profile-head">
            <header class="flex flex-wrap items-baseline gap-x-4 gap-y-1">
                <h3 class="text-xl font-bold">{{ profile.profile }}</h3>
                <p class="me-auto text-soft">{{ t('plan.profileSummary', { pieces: t('list.pieces', { n: profile.summary.pieces }), waste: percent(profile.summary.waste_percent) }) }}</p>
                <ul class="flex flex-wrap gap-x-5 gap-y-1 text-sm" :aria-label="t('plan.methods')">
                    <li v-for="{ algorithm, new_bars, waste_mm } in profile.comparison" :key="algorithm" :class="algorithm === profile.algorithm ? 'font-semibold' : 'text-soft'">
                        <i v-if="algorithm === profile.algorithm" class="me-1.5 inline-block h-3 w-1.5 bg-piece" aria-hidden="true"></i>{{ algorithm === profile.algorithm ? t('plan.chosen', { name: t(`plan.${algorithm}`) }) : t(`plan.${algorithm}`) }}:
                        {{ t('plan.candidate', { bars: t('plan.bars', { n: new_bars }), waste: mm(waste_mm) }) }}
                    </li>
                </ul>
            </header>
            <p v-if="possibleSaving !== null" class="mt-1 text-sm" :class="possibleSaving ? 'text-soft' : 'font-semibold text-act'">
                {{ possibleSaving ? t('plan.nearBest', { bars: t('plan.bars', { n: possibleSaving }) }) : `✓ ${t('plan.provenBest')}` }}
            </p>

            <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                <li v-for="kind in kinds" :key="kind.key">
                    <button
                        type="button"
                        class="flex cursor-default items-center gap-2 text-start"
                        @mouseenter="highlighted = kind.key"
                        @mouseleave="highlighted = null"
                        @focus="highlighted = kind.key"
                        @blur="highlighted = null"
                    >
                        <span class="min-w-6 px-1.5 text-center font-mono" :style="kind.style">{{ kind.mark }}</span>
                        <span>{{ kind.label }} <span class="text-soft">{{ mm(kind.length) }} × {{ kind.count }}</span></span>
                    </button>
                </li>
            </ul>
        </div>

        <ol class="mt-3 space-y-3">
            <BarRow v-for="(bar, index) in profile.bars" :key="index" :bar="bar" :index="index" :kinds="kinds" :longest="longest" :highlighted="highlighted" />
        </ol>
    </section>
</template>
