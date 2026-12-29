<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import LocaleFlag from '@/components/LocaleFlag.vue';
import { useTranslation } from '@/composables/useTranslation';
import { switchLocale } from '@/lib/locale';

/** The languages of the app side by side. The red star marks the current one. */
const { t, locale } = useTranslation();
const page = usePage();
</script>

<template>
    <nav
        class="flex flex-wrap justify-center gap-x-4"
        :aria-label="t('Language')"
    >
        <button
            v-for="(name, code) in page.props.locales"
            :key="code"
            type="button"
            class="band-type relative flex min-h-11 items-center gap-2 px-4 text-muted-foreground transition-colors duration-200 hover:text-foreground"
            :class="{ 'text-foreground': code === locale }"
            :lang="code"
            :aria-current="code === locale ? 'true' : undefined"
            @click="switchLocale(code)"
        >
            <!-- The star stands in the padding, outside the flow, so all
                 languages keep their width and the row stays centred. -->
            <span
                v-if="code === locale"
                class="absolute left-0 text-signal"
                aria-hidden="true"
                >✦</span
            >
            <LocaleFlag :code="String(code)" />
            <!-- The letter-spacing also trails the last letter; taking it back
                 keeps the space on both sides of the name equal. -->
            <span class="-mr-[0.16em]">{{ name }}</span>
        </button>
    </nav>
</template>
