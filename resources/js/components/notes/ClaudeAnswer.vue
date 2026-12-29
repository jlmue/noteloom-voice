<script setup lang="ts">
import { ExternalLink } from '@lucide/vue';
import ClaudeIcon from '@/components/ClaudeIcon.vue';
import ThinkingOrb from '@/components/ThinkingOrb.vue';
import { useTranslation } from '@/composables/useTranslation';
import { formatMoment } from '@/lib/dates';
import { splitLinks } from '@/lib/links';
import type { SolutionSource } from '@/types';

/**
 * Something Claude wrote, a solution or a chat reply, with clickable links and its sources.
 */
interface Props {
    status: 'searching' | 'found' | 'failed';
    content: string | null;
    sources: SolutionSource[];
    createdAt: string | null;
}

defineProps<Props>();

const { t } = useTranslation();
</script>

<template>
    <div class="flex gap-3">
        <ClaudeIcon class="mt-0.5 size-6 shrink-0" />

        <div class="min-w-0 flex-1">
            <header class="flex min-h-7 items-center gap-2">
                <span class="font-title text-sm">Claude</span>
                <span v-if="createdAt" class="readout text-muted-foreground">
                    {{ formatMoment(createdAt) }}
                </span>
                <slot name="actions" />
            </header>

            <div
                v-if="status === 'searching'"
                class="mt-1 flex items-center gap-3 text-muted-foreground"
            >
                <ThinkingOrb state="searching" />
                <span class="text-sm">{{
                    t('Claude is searching the web')
                }}</span>
            </div>

            <p v-else-if="status === 'failed'" class="mt-1 text-sm text-danger">
                {{ t('This search did not work. Please try again.') }}
            </p>

            <p
                v-else
                class="mt-1 text-sm leading-relaxed break-words whitespace-pre-line"
            >
                <template
                    v-for="(part, index) in splitLinks(content ?? '')"
                    :key="index"
                >
                    <a
                        v-if="part.href"
                        :href="part.href"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="link-mark"
                        >{{ part.text }}</a
                    >
                    <template v-else>{{ part.text }}</template>
                </template>
            </p>

            <ul
                v-if="sources.length > 0"
                class="mt-3 flex flex-col gap-1 border-t border-border pt-3"
                :aria-label="t('Sources')"
            >
                <li
                    v-for="source in sources"
                    :key="source.url"
                    class="flex min-w-0 items-center gap-1.5"
                >
                    <ExternalLink
                        class="size-3.5 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <a
                        :href="source.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="link-mark truncate text-sm"
                        >{{ source.title }}</a
                    >
                </li>
            </ul>
        </div>
    </div>
</template>
