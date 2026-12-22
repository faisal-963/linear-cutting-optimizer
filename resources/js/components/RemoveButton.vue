<script setup>
defineProps({ label: { type: String, required: true } });
</script>

<template>
    <button type="button" class="grid place-items-center rounded-md text-soft hover:bg-danger/15 hover:text-danger" :title="label" :aria-label="label">
        <svg viewBox="0 0 20 20" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15" /></svg>
    </button>
</template>
