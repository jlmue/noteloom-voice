<script setup lang="ts">
/**
 * The orange important mark: it pulses on a marked entry, stands still as a label, and is an empty ring unmarked.
 */
interface Props {
    active?: boolean;
    pulsing?: boolean;
}

withDefaults(defineProps<Props>(), { active: true, pulsing: false });
</script>

<template>
    <span class="relative inline-flex size-2.5 shrink-0" aria-hidden="true">
        <span
            v-if="active && pulsing"
            class="absolute inline-flex size-full animate-ping rounded-full bg-attention opacity-60 [animation-duration:2.8s] motion-reduce:hidden"
        ></span>
        <span
            class="relative inline-flex size-full rounded-full transition-colors duration-200"
            :class="active ? 'bg-attention' : 'border border-current'"
        ></span>
    </span>
</template>
