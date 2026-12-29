<script setup lang="ts">
import { Head, InfiniteScroll, Link, router } from '@inertiajs/vue3';
import { Archive, Check, Clock, RotateCcw } from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import EmptyState from '@/components/notes/EmptyState.vue';
import ImportantDot from '@/components/notes/ImportantDot.vue';
import ThinkingOrb from '@/components/ThinkingOrb.vue';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/composables/useTranslation';
import { formatDueDate, formatMoment } from '@/lib/dates';
import { changingEntries, without } from '@/lib/entries';
import { index } from '@/routes/archive';
import { store as restoreNote } from '@/routes/notes/restoration';
import { store as restoreTask } from '@/routes/tasks/restoration';
import type { EntryKind, Note, ScrollList, Task } from '@/types';

/**
 * The archive of deleted notes and tasks; a restored finished task comes back reopened.
 */
interface Props {
    /** Which half of the archive is on screen. */
    kind: EntryKind;
    /** The archived tasks or notes, the one archived last first. */
    entries: ScrollList<Task | Note>;
    counts: Record<EntryKind, number>;
    /** After how many days a finished task is archived. */
    daysUntilArchived: number;
    /** After how many months an archived note is deleted for good. */
    monthsUntilNotesDeleted: number;
}

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Archive', href: index() }],
    },
});

const { t } = useTranslation();

const kinds = computed(() => [
    { kind: 'task' as const, label: t('Tasks'), count: props.counts.task },
    { kind: 'note' as const, label: t('Notes'), count: props.counts.note },
]);

/** What happens to the entries of the half on screen. */
const fate = computed(() => {
    if (props.kind === 'task') {
        return t('Archived tasks stay here.');
    }

    return props.monthsUntilNotesDeleted === 1
        ? t('An archived note is deleted for good after one month.')
        : t('An archived note is deleted for good after :months months.', {
              months: props.monthsUntilNotesDeleted,
          });
});

/** Only a task has these; a note answers with nothing. */
function completedAt(entry: Task | Note): string | null {
    return 'completed_at' in entry ? entry.completed_at : null;
}

function dueDate(entry: Task | Note): string | null {
    return 'due_date' in entry ? entry.due_date : null;
}

/** The entry leaves the archive list at once; the server sends the new counts. */
function restoreEntry(entry: Task | Note): void {
    const route =
        props.kind === 'task' ? restoreTask(entry.id) : restoreNote(entry.id);

    router.visit(route.url, {
        method: route.method,
        ...changingEntries(without(entry)),
    });
}
</script>

<template>
    <Head :title="t('Archive')" />

    <h1 class="sr-only">{{ t('Archive') }}</h1>

    <!-- Two children, like every settings section: on wide screens the layout
         puts the heading on the left and everything else on the right. -->
    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            :title="t('Archive')"
            :description="
                t(
                    'Deleted tasks and notes land here. Finished tasks follow :days days after they were completed.',
                    { days: daysUntilArchived },
                )
            "
        />

        <div class="space-y-6">
            <!-- Tasks and notes are two lists, so the archive shows one at a time. -->
            <nav
                class="flex border border-input"
                :aria-label="t('What to show')"
            >
                <Link
                    v-for="option in kinds"
                    :key="option.kind"
                    :href="
                        index.url(undefined, { query: { kind: option.kind } })
                    "
                    class="band-type flex h-11 flex-1 items-center justify-center gap-2 transition-colors duration-200"
                    :class="
                        option.kind === kind
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-card text-muted-foreground hover:text-foreground'
                    "
                    :aria-current="option.kind === kind ? 'page' : undefined"
                    preserve-scroll
                >
                    {{ option.label }}
                    <span class="readout opacity-70">{{ option.count }}</span>
                </Link>
            </nav>

            <p class="readout text-muted-foreground">{{ fate }}</p>

            <InfiniteScroll
                v-if="entries.data.length > 0"
                :key="kind"
                data="entries"
                as="ul"
                class="flex flex-col border-t border-border"
                preserve-url
            >
                <li
                    v-for="entry in entries.data"
                    :key="entry.id"
                    class="flex flex-col gap-2 border-b border-border py-4"
                >
                    <h2
                        class="flex items-center gap-2.5 font-title text-base leading-snug break-words"
                    >
                        <ImportantDot v-if="entry.is_important" />
                        {{ entry.title }}
                    </h2>
                    <p
                        class="line-clamp-3 text-sm break-words whitespace-pre-line text-muted-foreground"
                    >
                        {{ entry.content }}
                    </p>
                    <p
                        class="readout flex flex-wrap items-center gap-x-4 gap-y-1 text-muted-foreground"
                    >
                        <span
                            v-if="entry.archived_at"
                            class="flex items-center gap-1.5"
                        >
                            <Archive class="size-3.5" aria-hidden="true" />
                            {{
                                t('Archived :date', {
                                    date: formatMoment(entry.archived_at),
                                })
                            }}
                        </span>
                        <span
                            v-if="completedAt(entry)"
                            class="flex items-center gap-1.5"
                        >
                            <Check class="size-3.5" aria-hidden="true" />
                            {{
                                t('Done :date', {
                                    date: formatMoment(
                                        completedAt(entry) ?? '',
                                    ),
                                })
                            }}
                        </span>
                        <span
                            v-if="dueDate(entry)"
                            class="flex items-center gap-1.5"
                        >
                            <Clock class="size-3.5" aria-hidden="true" />
                            {{
                                t('Due :date', {
                                    date: formatDueDate(dueDate(entry) ?? ''),
                                })
                            }}
                        </span>
                    </p>
                    <Button
                        variant="outline"
                        size="sm"
                        class="h-11 self-start lg:h-8"
                        :aria-label="
                            t('Restore “:title”', { title: entry.title })
                        "
                        @click="restoreEntry(entry)"
                    >
                        <RotateCcw aria-hidden="true" />
                        {{ t('Restore') }}
                    </Button>
                </li>

                <template #loading>
                    <li
                        class="flex items-center justify-center gap-3 py-4 text-muted-foreground"
                    >
                        <ThinkingOrb state="searching" />
                        <span class="band-type">{{ t('Loading more') }}</span>
                    </li>
                </template>
            </InfiniteScroll>

            <EmptyState
                v-else-if="kind === 'task'"
                :title="t('No archived tasks')"
                :description="
                    t(
                        'A task you delete lands here. A task you finish follows after :days days.',
                        { days: daysUntilArchived },
                    )
                "
            />
            <EmptyState
                v-else
                :title="t('No archived notes')"
                :description="t('A note you delete lands here.')"
            />
        </div>
    </div>
</template>
