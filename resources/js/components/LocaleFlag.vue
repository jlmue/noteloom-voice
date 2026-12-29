<script setup lang="ts">
// Drawn as circles in the vector itself, so the rim stays crisp at any size.
import flagDe from 'circle-flags/flags/de.svg?raw';
import flagGb from 'circle-flags/flags/gb.svg?raw';
import flagRu from 'circle-flags/flags/ru.svg?raw';
import { computed } from 'vue';

/**
 * The round flag next to a language name, as in the portfolio. It only
 * decorates the name beside it, so screen readers skip it.
 */
const props = defineProps<{
    /** Language code, for example `de`. */
    code: string;
}>();

const FLAGS: Record<string, string> = { de: flagDe, en: flagGb, ru: flagRu };

/**
 * Every flag file names its clipping mask "a". Two flags on one page would
 * share that name, so each gets its own.
 */
const markup = computed(() => {
    const flag = FLAGS[props.code];

    return flag
        ? flag
              .replaceAll('id="a"', `id="flag-${props.code}"`)
              .replaceAll('url(#a)', `url(#flag-${props.code})`)
        : null;
});
</script>

<template>
    <!-- The markup is a file of the circle-flags package, not user content.
         The ring keeps the white in the flags off a light background.
         The flag always fills the circle, also inside a menu item, which
         would otherwise give every icon its own fixed size. -->
    <span
        v-if="markup"
        class="inline-flex size-[1.25em] shrink-0 overflow-hidden rounded-full ring-1 ring-foreground/25 [&>svg]:block [&>svg]:size-full!"
        aria-hidden="true"
        v-html="markup"
    />
</template>
