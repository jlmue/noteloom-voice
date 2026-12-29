<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import LocaleFlag from '@/components/LocaleFlag.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/composables/useTranslation';
import { switchLocale } from '@/lib/locale';

/**
 * The language picker of the top bar: the current language as a short code, the list on click.
 */
const { t, locale } = useTranslation();
const page = usePage();
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger
            class="group band-type flex min-h-11 items-center gap-1.5 px-2 text-muted-foreground transition-colors duration-200 hover:text-foreground data-[state=open]:text-foreground lg:text-band-muted lg:hover:text-band-foreground lg:focus-visible:outline-band-foreground lg:data-[state=open]:text-band-foreground"
            :aria-label="t('Language')"
        >
            <LocaleFlag :code="locale" />
            <span aria-hidden="true">{{ locale }}</span>
            <!-- The code's letter-spacing trails its last letter; the arrow moves back by it. -->
            <ChevronDown
                class="-ml-[0.16em] size-3.5 transition-transform duration-200 group-data-[state=open]:rotate-180"
                aria-hidden="true"
            />
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-44">
            <DropdownMenuItem
                v-for="(name, code) in page.props.locales"
                :key="code"
                class="min-h-11 cursor-pointer"
                :lang="code"
                :aria-current="code === locale ? 'true' : undefined"
                @select="switchLocale(code)"
            >
                <LocaleFlag :code="String(code)" />
                {{ name }}
                <span
                    v-if="code === locale"
                    class="ml-auto text-signal"
                    aria-hidden="true"
                    >✦</span
                >
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
