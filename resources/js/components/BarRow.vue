<script setup>
import { computed, ref } from 'vue';
import { mm } from '../format';
import { number, t } from '../kit/i18n';
import { prefs } from '../kit/prefs';
import { pieceKey } from '../pieces';

/**
 * One bar, drawn to scale.
 *
 * The drawing is always left to right, in Arabic too. It shows a physical bar with position 0 at
 * the saw's stop, and the operator measures from there; mirroring it would turn every position
 * around. Only the texts follow the language.
 */
const props = defineProps({
    bar: { type: Object, required: true },
    index: { type: Number, required: true },
    kinds: { type: Array, required: true }, // from pieceKinds(): letter and colour per kind of piece
    longest: { type: Number, required: true }, // length of the longest bar in the plan = 100 % width
    highlighted: { type: String, default: null },
});

const pct = (length) => (length / props.bar.stock_length) * 100;
const textDir = computed(() => (prefs.locale === 'ar' ? 'rtl' : 'ltr'));

// The bar as positioned segments, left to right: trim | piece | kerf | piece | kerf | ... | remainder | trim
const segments = computed(() => {
    const { stock_length: total, trim_per_end: trim, cuts, remaining_mm: rest, remainder } = props.bar;
    const list = [];

    if (trim > 0) list.push({ type: 'trim', start: 0, length: trim });
    for (const cut of cuts) {
        const kind = props.kinds.find(({ key }) => key === pieceKey(cut.label, cut.length));
        list.push({ type: 'piece', start: cut.position, length: cut.length, kind });
        if (cut.kerf_after > 0) list.push({ type: 'kerf', start: cut.position + cut.length, length: cut.kerf_after });
    }
    if (rest > 0) list.push({ type: remainder, start: total - trim - rest, length: rest });
    if (trim > 0) list.push({ type: 'trim', start: total - trim, length: trim });

    return list;
});

function detailOf({ type, start, length, kind }) {
    if (type === 'piece') return t('bar.piece', { mark: kind.mark, label: kind.label, length: mm(length), from: number(start), to: number(start + length) });
    return t(`bar.${type}`, { length: mm(length), from: number(start) });
}

// Kerf and trim are a few mm on a 6 m bar, less than a pixel; they get a minimum width to stay visible.
const styleOf = ({ type, start, length, kind }) => {
    const width = `${pct(length)}%`;
    if (type === 'kerf') return { left: `${pct(start)}%`, width: `max(3px, ${width})` };
    if (type === 'trim') return { [start ? 'right' : 'left']: 0, width: `max(3px, ${width})` };
    return { left: `${pct(start)}%`, width, ...kind?.style };
};
const classOf = ({ type }) => ({ trim: 'trim z-1', kerf: 'bg-panel z-1', reusable_offcut: 'hatch keep', scrap: 'scrap' })[type];

// ---- Dimension line: distance from the left end to the start of each piece ----
const share = computed(() => props.bar.stock_length / props.longest);

/** Positions with enough room between their numbers; `gap` is the room one number needs, in % of the full width. */
function readable(gap) {
    const kept = [];
    let last = 0;
    for (const { type, start } of segments.value) {
        if (type === 'kerf' || type === 'trim') continue;
        const at = pct(start) * share.value;
        if (at - last >= gap && share.value * 100 - at >= gap * 1.3) {
            kept.push(start);
            last = at;
        }
    }
    return kept;
}
const ticks = computed(() => segments.value.filter(({ type, start }) => type !== 'kerf' && type !== 'trim' && start > 0).map(({ start }) => start));
const wideLabels = computed(() => readable(6));
const narrowLabels = computed(() => readable(14));

// ---- Reading the bar with the mouse, a finger or the arrow keys ----
const active = ref(null);
const line = computed(() => (active.value === null ? t('bar.done', { cuts: t('bar.cuts', { n: props.bar.cuts.length }), waste: mm(props.bar.waste_mm) }) : detailOf(segments.value[active.value])));

function step(by) {
    // Left and right mean left and right in the drawing, whatever the language. The kerf is skipped.
    let next = active.value ?? (by > 0 ? -1 : segments.value.length);
    do next += by;
    while (segments.value[next]?.type === 'kerf');
    if (segments.value[next]) active.value = next;
}

const description = computed(() => {
    const parts = segments.value.filter(({ type }) => type !== 'kerf' && type !== 'trim');
    const rest = parts.filter(({ type }) => type !== 'piece').map(detailOf)[0] ?? t('bar.noRest');
    return t('bar.describe', { bar: t('bar.name', { n: props.index + 1 }), cuts: parts.filter(({ type }) => type === 'piece').map(detailOf).join('; '), rest });
});
</script>

<template>
    <li class="bar-row">
        <div class="flex flex-wrap items-baseline gap-x-3 text-sm">
            <p>
                <i class="me-2 hidden h-3 w-3 border border-ink print:inline-block" aria-hidden="true"></i><!-- to tick off on paper -->
                <strong class="font-semibold">{{ t('bar.name', { n: index + 1 }) }}</strong>
                <span class="ms-2 text-soft">{{ t(`bar.${bar.source}`, { length: mm(bar.stock_length) }) }}</span>
            </p>
            <!-- Always one line, so pointing at a piece never moves the drawing. -->
            <p class="w-full truncate sm:ms-auto sm:w-auto" :class="active === null ? 'text-soft' : 'font-semibold'" aria-live="polite">{{ line }}</p>
        </div>

        <div dir="ltr">
            <div
                class="drawing relative mt-1 h-13"
                :style="{ width: `${share * 100}%`, animationDelay: `${Math.min(index, 8) * 50}ms` }"
                role="group"
                tabindex="0"
                :aria-label="description"
                @mouseleave="active = null"
                @blur="active = null"
                @keydown.left.prevent="step(-1)"
                @keydown.right.prevent="step(1)"
                @keydown.esc="active = null"
            >
                <div
                    v-for="(segment, i) in segments"
                    :key="i"
                    aria-hidden="true"
                    class="@container absolute inset-y-0 overflow-hidden transition-opacity"
                    :class="[classOf(segment), highlighted && segment.kind?.key !== highlighted && segment.type !== 'kerf' ? 'opacity-25' : '', active === i && segment.type !== 'kerf' ? 'picked' : '']"
                    :style="styleOf(segment)"
                    @mouseenter="active = i"
                    @click="active = i"
                >
                    <div v-if="segment.type === 'piece'" class="flex h-full flex-col items-center justify-center leading-tight">
                        <span class="flex flex-col items-center gap-x-1.5 @min-[3.25rem]:flex-row @min-[3.25rem]:items-baseline">
                            <span class="hidden font-mono text-xs @min-[.8rem]:inline">{{ segment.kind.mark }}</span>
                            <span class="hidden text-sm font-semibold tabular-nums @min-[2rem]:inline">{{ segment.length }}</span>
                        </span>
                        <span class="hidden max-w-full truncate px-1 text-xs @min-[7rem]:block" :dir="textDir">{{ segment.kind.label }}</span>
                    </div>
                    <div v-else-if="segment.type === 'reusable_offcut' || segment.type === 'scrap'" class="hidden h-full place-items-center @min-[6rem]:grid">
                        <span class="hatch-label px-2! py-0! text-sm" :class="segment.type === 'reusable_offcut' ? 'font-semibold' : ''" :dir="textDir">{{ t(segment.type === 'scrap' ? 'bar.scrapShort' : 'bar.keep', { n: segment.length }) }}</span>
                    </div>
                </div>
            </div>

            <div class="@container" aria-hidden="true">
                <div class="relative mt-1 h-6 border-t border-soft font-mono text-xs text-soft" :style="{ width: `${share * 100}%` }">
                    <i v-for="tick in [0, ...ticks]" :key="tick" class="absolute top-0 h-1.5 border-s border-soft" :style="{ left: `${pct(tick)}%` }"></i>
                    <i class="absolute end-0 top-0 h-1.5 border-e border-soft"></i>
                    <span class="absolute start-0 top-1.5">0</span>
                    <span
                        v-for="position in wideLabels"
                        :key="position"
                        class="absolute top-1.5 -translate-x-1/2"
                        :class="{ '@max-xl:hidden': !narrowLabels.includes(position) }"
                        :style="{ left: `${pct(position)}%` }"
                        >{{ position }}</span
                    >
                    <span class="absolute end-0 top-1.5 text-ink">{{ bar.stock_length }}</span>
                </div>
            </div>
        </div>
    </li>
</template>

<style scoped>
.picked { outline: 3px solid var(--ink); outline-offset: -3px; }
</style>
