<script setup lang="ts">
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

interface Props {
    label: string;
    /** Stands in for the label below `sm`; the label stays for screen readers. */
    icon: LucideIcon;
    href: NonNullable<InertiaLinkProps['href']>;
    /** Shows a pulsing orange dot at the label, with this text for screen readers. */
    notice?: string;
}

const props = defineProps<Props>();

const { isCurrentOrParentUrl } = useCurrentUrl();
const isActive = computed(() => isCurrentOrParentUrl(props.href));
</script>

<template>
    <Link
        :href="href"
        class="band-type group flex min-h-16 items-center justify-center gap-1.5 text-band-foreground focus-visible:outline-band-foreground lg:min-h-11 lg:px-2 xl:px-4"
        :aria-current="isActive ? 'page' : undefined"
        prefetch
    >
        <!-- The star always takes its place, so a label never moves when its tab is chosen.
             On large screens hover and keyboard focus let it show through faintly:
             a preview of the mark the tab gets when it is chosen. -->
        <span
            class="text-signal transition-opacity duration-300 ease-out motion-reduce:transition-none"
            :class="
                isActive
                    ? 'opacity-100'
                    : 'opacity-0 lg:group-hover:opacity-45 lg:group-focus-visible:opacity-45'
            "
            aria-hidden="true"
            >✦</span
        >
        <span class="relative">
            <component
                :is="icon"
                class="size-6 sm:hidden"
                :stroke-width="1.5"
                aria-hidden="true"
            />
            <span class="sr-only sm:not-sr-only">{{ label }}</span>
            <span
                v-if="notice"
                class="absolute -top-2 -right-1 flex size-2"
                data-test="tab-notice"
            >
                <span
                    class="absolute inline-flex size-full animate-ping rounded-full bg-attention opacity-60 [animation-duration:2.8s] motion-reduce:hidden"
                    aria-hidden="true"
                ></span>
                <span
                    class="relative inline-flex size-2 rounded-full bg-attention"
                    aria-hidden="true"
                ></span>
                <span class="sr-only">{{ notice }}</span>
            </span>
        </span>
    </Link>
</template>
