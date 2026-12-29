<script setup lang="ts">
interface Props {
    title: string;
    description: string;
}

defineProps<Props>();
</script>

<template>
    <div
        class="flex flex-col items-center gap-3 border border-dashed border-input px-6 py-14 text-center"
    >
        <span class="text-2xl text-hairline" aria-hidden="true">✦</span>
        <h2 class="font-title text-lg">{{ title }}</h2>
        <p class="max-w-xs text-sm text-muted-foreground">{{ description }}</p>
        <slot />
    </div>
</template>
