<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <!-- Wide screens: the page heading is set like the titles of the other pages. -->
    <header
        :class="
            variant === 'small' ? '' : 'mb-8 space-y-0.5 lg:mb-10 lg:space-y-3'
        "
    >
        <h2
            :class="
                variant === 'small'
                    ? 'mb-0.5 text-base font-medium lg:mb-1 lg:font-title lg:text-lg lg:font-normal'
                    : 'text-xl font-semibold tracking-tight lg:font-display lg:text-5xl lg:leading-none lg:font-normal lg:tracking-normal'
            "
        >
            {{ title
            }}<span
                v-if="variant === 'default'"
                class="hidden text-signal lg:inline"
                aria-hidden="true"
                >✦</span
            >
        </h2>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
    </header>
</template>
