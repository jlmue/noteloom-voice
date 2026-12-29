<script setup lang="ts">
import { Moon, Sun } from '@lucide/vue';
import { useMounted } from '@vueuse/core';
import { computed } from 'vue';
import { useAppearance } from '@/composables/useAppearance';
import { useTranslation } from '@/composables/useTranslation';

/**
 * Switches between light and dark, showing the mode a click leads to (a moon by day, a sun by night).
 */
const { resolvedAppearance, updateAppearance } = useAppearance();
const { t } = useTranslation();

// The server does not know the theme, so the first render is the same on both
// sides (a moon) and the real mode shows once the page is mounted.
const isMounted = useMounted();
const isDark = computed(
    () => isMounted.value && resolvedAppearance.value === 'dark',
);

function toggle(event: MouseEvent): void {
    updateAppearance(
        isDark.value ? 'light' : 'dark',
        event.currentTarget as Element,
    );
}
</script>

<template>
    <button
        type="button"
        class="flex size-11 items-center justify-center text-muted-foreground transition-colors duration-200 hover:text-foreground lg:text-band-muted lg:hover:text-band-foreground lg:focus-visible:outline-band-foreground"
        :aria-label="
            isDark ? t('Switch to light mode') : t('Switch to dark mode')
        "
        @click="toggle"
    >
        <component
            :is="isDark ? Sun : Moon"
            class="size-5"
            aria-hidden="true"
        />
    </button>
</template>
