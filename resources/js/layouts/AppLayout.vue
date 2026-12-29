<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { useMediaQuery } from '@vueuse/core';
import { computed } from 'vue';
import AppearanceToggle from '@/components/AppearanceToggle.vue';
import LanguageCodes from '@/components/LanguageCodes.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Toaster } from '@/components/ui/sonner';
import UserAvatar from '@/components/UserAvatar.vue';
import UserMenuContent from '@/components/UserMenuContent.vue';
import VoiceDock from '@/components/voice/VoiceDock.vue';
import { useTranslation } from '@/composables/useTranslation';
import { index as notesIndex } from '@/routes/notes';
import type { BreadcrumbItem } from '@/types';

/**
 * One column for the thumb with the dock fixed to the bottom; from `lg` the dock is the middle of the top bar.
 */
const props = defineProps<{
    /** Set by the settings pages of the starter kit; this layout has no breadcrumbs. */
    breadcrumbs?: BreadcrumbItem[];
    /** Set with setLayoutProps by a page that needs more room on a wide screen, such as the timeline. */
    wide?: boolean;
}>();

const { t } = useTranslation();
const page = usePage();
const user = computed(() => page.props.auth.user);
const isLargeScreen = useMediaQuery('(min-width: 1024px)');

/** Top bar and page share one width, so the tabs stay in line with the content. */
const widthClass = computed(() =>
    props.wide ? 'lg:max-w-(--breakpoint-2xl)' : 'lg:max-w-6xl',
);
</script>

<template>
    <div class="min-h-svh bg-background">
        <header
            class="border-b border-hairline lg:sticky lg:top-0 lg:z-40 lg:bg-band lg:text-band-foreground"
        >
            <div
                class="mx-auto flex h-14 max-w-2xl items-center justify-between px-4 lg:grid lg:h-16 lg:grid-cols-[1fr_auto_1fr] lg:px-8"
                :class="widthClass"
            >
                <Link
                    :href="notesIndex()"
                    class="font-display text-xl lg:justify-self-start lg:text-2xl lg:focus-visible:outline-band-foreground"
                    :aria-label="t('NoteLoom Voice, go to your notes')"
                >
                    NoteLoom<span class="text-signal" aria-hidden="true"
                        >✦</span
                    >
                </Link>

                <VoiceDock />

                <!-- Language and dark mode sit right beside the account menu. -->
                <div
                    class="flex items-center gap-1 lg:justify-self-end xl:gap-3"
                >
                    <LanguageCodes />
                    <AppearanceToggle />

                    <DropdownMenu>
                        <DropdownMenuTrigger
                            class="rounded-full lg:outline-offset-2 lg:hover:outline lg:hover:outline-band-muted lg:focus-visible:outline-band-foreground"
                            :aria-label="t('Account menu')"
                        >
                            <UserAvatar :user="user" class="size-11" />
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-56">
                            <UserMenuContent :user="user" />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </header>

        <!-- pb-40 clears the fixed dock of the phone; a wide screen has nothing fixed at the bottom. -->
        <main
            class="mx-auto max-w-2xl px-4 pt-6 pb-40 lg:px-8 lg:pt-10 lg:pb-24"
            :class="widthClass"
        >
            <slot />
        </main>

        <!-- A phone shows a toast at the top, clear of the dock; a wide screen keeps it out of the way at the bottom right. -->
        <Toaster :position="isLargeScreen ? 'bottom-right' : 'top-center'" />
    </div>
</template>
