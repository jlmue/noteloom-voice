<script setup lang="ts">
interface Props {
    title: string;
    /** A measurement next to the title, such as "9 entries". */
    readout: string;
}

defineProps<Props>();
</script>

<template>
    <header class="flex animate-reveal items-end justify-between gap-4">
        <div>
            <p class="readout text-muted-foreground">{{ readout }}</p>
            <h1 class="mt-1 font-display text-4xl leading-none sm:text-5xl">
                {{ title }}<span class="text-signal" aria-hidden="true">✦</span>
            </h1>
        </div>
        <slot />
    </header>
</template>
