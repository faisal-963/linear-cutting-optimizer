<script setup>
import { ref, watch } from 'vue';

/** A panel that shows its values in one line until it is opened. `force` opens it, e.g. for an error inside. */
const props = defineProps({ title: { type: String, required: true }, summary: String, force: Boolean });
const details = ref(null);

function open() {
    details.value.open = true;
    details.value.scrollIntoView({ block: 'nearest' });
}
watch(() => props.force, (force) => force && open());
defineExpose({ open });
</script>

<template>
    <details ref="details" class="group bg-panel">
        <summary class="flex cursor-pointer list-none items-center gap-3 px-4 py-2.5 hover:text-act [&::-webkit-details-marker]:hidden">
            <span class="font-semibold">{{ title }}</span>
            <span class="ms-auto truncate text-sm text-soft group-open:hidden">{{ summary }}</span>
            <svg viewBox="0 0 20 20" class="h-4 w-4 shrink-0 text-soft transition-transform group-open:rotate-180 group-open:ms-auto" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 8l5 5 5-5" /></svg>
        </summary>
        <div class="px-4 pt-1 pb-4"><slot /></div>
    </details>
</template>
