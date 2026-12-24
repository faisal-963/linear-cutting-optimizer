<script setup>
import { computed } from 'vue';
import { mm } from '../format';
import { t } from '../kit/i18n';
import { pieceKey, pieceKinds } from '../pieces';

/**
 * One label per piece, to stick on after the cut: what it is, how long, and from which bar.
 * Three across and eight down on an A4 sheet of labels, in the order of the saw.
 */
const props = defineProps({ result: { type: Object, required: true }, name: { type: String, default: '' } });
const emit = defineEmits(['print', 'close']);

const labels = computed(() =>
    props.result.profiles.flatMap((profile) => {
        const kinds = pieceKinds(profile);
        return profile.bars.flatMap((bar, b) =>
            bar.cuts.map((cut) => ({
                ...cut,
                profile: profile.profile,
                bar: b + 1,
                kind: kinds.find(({ key }) => key === pieceKey(cut.label, cut.length)),
                place: { left: `${(cut.position / bar.stock_length) * 100}%`, width: `${(cut.length / bar.stock_length) * 100}%` },
            })),
        );
    }),
);
</script>

<template>
    <section>
        <div class="mb-4 flex flex-wrap items-center gap-3 print:hidden">
            <div class="me-auto">
                <h2 class="text-lg font-bold">{{ t('labels.title') }}</h2>
                <p class="text-sm text-soft">{{ t('labels.hint', { pieces: t('list.pieces', { n: labels.length }) }) }}</p>
            </div>
            <button type="button" class="btn-secondary" @click="emit('close')">{{ t('labels.back') }}</button>
            <button type="button" class="btn" @click="emit('print')">{{ t('plan.print') }}</button>
        </div>

        <ol class="grid grid-cols-[repeat(auto-fill,minmax(17rem,1fr))] gap-2 print:grid-cols-3 print:gap-[2mm]">
            <li v-for="(label, i) in labels" :key="i" class="flex break-inside-avoid flex-col justify-between border border-line bg-panel p-3 print:h-[32mm] print:p-[2mm]">
                <div class="flex items-start gap-3">
                    <span class="grid h-11 min-w-11 place-items-center px-1 font-mono text-2xl" :style="label.kind.style">{{ label.kind.mark }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xl leading-tight font-bold tabular-nums">{{ mm(label.length) }}</p>
                        <p class="truncate font-semibold">{{ label.label }}</p>
                    </div>
                    <span class="text-sm text-soft tabular-nums">{{ i + 1 }}/{{ labels.length }}</span>
                </div>
                <p class="mt-1 truncate text-sm text-soft">{{ label.profile }} · {{ t('bar.name', { n: label.bar }) }}<template v-if="name"> · {{ name }}</template></p>
                <!-- where the piece sits in its bar; left to right, like the drawing of the plan -->
                <div dir="ltr" class="relative mt-1 h-2 border border-soft" aria-hidden="true"><i class="absolute inset-y-0" :style="{ ...label.place, ...label.kind.style }"></i></div>
            </li>
        </ol>
    </section>
</template>
