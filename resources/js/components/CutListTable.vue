<script setup>
import { computed } from 'vue';
import { t } from '../kit/i18n';
import RemoveButton from './RemoveButton.vue';

const items = defineModel({ type: Array, required: true });
const emit = defineEmits(['add-row', 'load-sample', 'clear', 'remove']);

const props = defineProps({
    errors: { type: Object, default: () => ({}) }, // '<row id>.length' → message
    suggestions: { type: Array, default: () => [] }, // hints while typing; any profile name is accepted
    markOf: { type: Function, required: true }, // row → its letter and colour in the plan
    fresh: { type: Array, default: () => [] }, // ids of rows added just now
    paste: { type: Function, required: true }, // (text, row index) → number of rows it added
});

/** Cells copied from a spreadsheet become rows; any other text is pasted into the field as usual. */
function onPaste(event, index) {
    if (props.paste(event.clipboardData.getData('text'), index)) event.preventDefault();
}

const totalPieces = computed(() => items.value.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0));
const errorsOf = (item) => ['profile', 'label', 'length', 'quantity'].map((field) => props.errors[`${item.id}.${field}`]).filter(Boolean);
const wrong = (item, field) => ({ wrong: props.errors[`${item.id}.${field}`] });
const nameOf = (field, index) => t('list.of', { field: t(`list.${field}`), line: index + 1 });
</script>

<template>
    <section>
        <div class="mb-2 flex flex-wrap items-center gap-x-3 gap-y-1">
            <h2 class="flex items-center gap-2.5 text-lg font-bold"><span class="step">2</span>{{ t('list.title') }}</h2>
            <p class="me-auto text-sm text-soft">{{ t('list.total', { lines: t('list.lines', { n: items.length }), pieces: t('list.pieces', { n: totalPieces }) }) }}</p>
            <div class="flex">
                <button type="button" class="row-action" @click="emit('load-sample')">{{ t('list.sample') }}</button>
                <button type="button" class="row-action-danger disabled:opacity-50" :disabled="!items.length" @click="emit('clear')">{{ t('list.clear') }}</button>
            </div>
        </div>

        <datalist id="profile-suggestions">
            <option v-for="profile in suggestions" :key="profile" :value="profile" />
        </datalist>

        <div class="@container bg-panel p-3">
            <template v-if="items.length">
                <!-- Column names when a line fits in one row; every field also has its own aria-label. -->
                <div class="line mb-1 hidden! text-sm font-semibold text-soft @min-[28rem]:grid!" aria-hidden="true">
                    <span></span><span>{{ t('list.profile') }}</span><span>{{ t('list.name') }}</span>
                    <span class="num">{{ t('list.length') }} ({{ t('unit.mmShort') }})</span><span class="num">{{ t('list.quantity') }}</span><span></span>
                </div>
                <ul class="space-y-3 @min-[28rem]:space-y-1">
                    <li v-for="(item, index) in items" :key="item.id" :class="{ land: fresh.includes(item.id) }" @paste="onPaste($event, index)">
                        <div class="line">
                            <!-- The same letter and colour as in the drawing; hatched while the piece has no place in a plan. -->
                            <span v-if="markOf(item)" class="grid w-7 place-items-center font-mono text-sm" :style="markOf(item).style" :title="t('list.mark', { mark: markOf(item).mark })">{{ markOf(item).mark }}</span>
                            <span v-else class="hatch w-7" :title="t('list.notPlanned')"></span>

                            <input v-model="item.profile" list="profile-suggestions" class="input" :class="wrong(item, 'profile')" :aria-label="nameOf('profile', index)" :placeholder="t('list.profile')" />
                            <input :id="`item-${item.id}`" v-model="item.label" class="input" :class="wrong(item, 'label')" :aria-label="nameOf('name', index)" :placeholder="t('list.name')" />
                            <span class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-2 flex items-center text-sm text-soft @min-[28rem]:hidden" aria-hidden="true">{{ t('list.length') }}</span>
                                <input v-model.number="item.length" type="number" inputmode="numeric" min="1" class="input num" :class="wrong(item, 'length')" :aria-label="nameOf('length', index)" />
                            </span>
                            <span class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-2 flex items-center text-sm text-soft @min-[28rem]:hidden" aria-hidden="true">{{ t('list.quantity') }}</span>
                                <input v-model.number="item.quantity" type="number" inputmode="numeric" min="1" class="input num" :class="wrong(item, 'quantity')" :aria-label="nameOf('quantity', index)" />
                            </span>
                            <RemoveButton :label="t('list.remove', { line: index + 1 })" @click="emit('remove', index)" />
                        </div>
                        <p v-for="message in errorsOf(item)" :key="message" class="ps-8 text-sm text-danger">{{ message }}</p>
                    </li>
                </ul>
                <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3">
                    <button type="button" class="row-action" @click="emit('add-row')">+ {{ t('list.add') }}</button>
                    <span class="text-sm text-soft">{{ t('list.paste') }}</span>
                </div>
            </template>

            <div v-else class="hatch flex flex-col items-center gap-3 px-4 py-10 text-center">
                <p class="hatch-label">{{ t('list.empty') }}</p>
                <div class="flex flex-wrap justify-center gap-2">
                    <button type="button" class="btn" @click="emit('add-row')">{{ t('list.add') }}</button>
                    <button type="button" class="btn-secondary" @click="emit('load-sample')">{{ t('list.sample') }}</button>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
/* In a narrow column (a phone, a small laptop) a line takes two rows: profile and name, then length and quantity with their names inside.
   Those names sit on the physical left, because numbers are right-aligned in both languages (.num). */
.line { display: grid; grid-template-columns: auto 1fr 1fr 2rem; gap: 4px; }
.line > :first-child { grid-row: span 2; }
.line > :nth-child(3) { grid-column: 3 / -1; }
.line .input { padding: .3rem .5rem; }
@container (min-width: 28rem) {
    .line { grid-template-columns: 1.75rem 1fr 1.5fr 5.25rem 3.25rem 1.75rem; }
    .line > :first-child { grid-row: auto; }
    .line > :nth-child(3) { grid-column: auto; }
}
</style>
