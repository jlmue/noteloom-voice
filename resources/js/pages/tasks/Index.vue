<script setup lang="ts">
import ImportantDot from '@/components/notes/ImportantDot.vue';
import { Head, InfiniteScroll } from '@inertiajs/vue3';
import { useMediaQuery } from '@vueuse/core';
import { computed } from 'vue';
import EmptyState from '@/components/notes/EmptyState.vue';
import ListHeader from '@/components/notes/ListHeader.vue';
import TaskBoard from '@/components/tasks/TaskBoard.vue';
import TaskCard from '@/components/tasks/TaskCard.vue';
import TaskEditor from '@/components/tasks/TaskEditor.vue';
import ThinkingOrb from '@/components/ThinkingOrb.vue';
import { Button } from '@/components/ui/button';
import { useEntryFilters } from '@/composables/useEntryFilters';
import { useEntryEditor } from '@/composables/useEntryEditor';
import { useHighlightedEntry } from '@/composables/useHighlightedEntry';
import { useTranslation } from '@/composables/useTranslation';
import { index } from '@/routes/tasks';
import type { ListFilters, ScrollList, Task } from '@/types';

interface Props {
    /**
     * Tasks in the order of the list: open ones by priority (important first,
     * then the earliest due date), then completed ones. More load on scroll.
     */
    entries: ScrollList<Task>;
    openCount: number;
    /** What the list is narrowed to. */
    filters: ListFilters;
}

const props = defineProps<Props>();

const { t } = useTranslation();
const { highlightedId } = useHighlightedEntry();
const highlightedTaskId = computed(() => highlightedId('task'));
const editor = useEntryEditor<Task>();
const { isOpen: isEditorOpen, editedEntry: editedTask } = editor;

const isLargeScreen = useMediaQuery('(min-width: 1024px)');

const openTasks = computed(() =>
    props.entries.data.filter((task) => task.completed_at === null),
);

const sections = computed(() =>
    [
        {
            title: t('High priority'),
            isHighPriority: true,
            tasks: openTasks.value.filter((task) => task.is_important),
        },
        {
            title: t('Normal'),
            isHighPriority: false,
            tasks: openTasks.value.filter((task) => !task.is_important),
        },
        {
            title: t('Done'),
            isHighPriority: false,
            tasks: props.entries.data.filter(
                (task) => task.completed_at !== null,
            ),
        },
    ].filter((section) => section.tasks.length > 0),
);

const { search, isFiltered, changeFilters, clearFilters } = useEntryFilters(
    () => props.filters,
    (query) => index.url(undefined, { query }),
);

const openCountLabel = computed(() =>
    t(':count open', { count: props.openCount }),
);
</script>

<template>
    <Head :title="t('Tasks')" />

    <div class="flex flex-col gap-6">
        <ListHeader
            v-model:search="search"
            :title="t('Tasks')"
            :readout="openCountLabel"
            :filters="filters"
            :is-filtered="isFiltered"
            :search-label="t('Search tasks')"
            @change="changeFilters"
            @clear="clearFilters"
            @write="editor.openEditor()"
        >
            <!-- The board puts its column names here, so they stay fixed with the head. -->
            <template #below>
                <div
                    id="task-board-headings"
                    class="hidden lg:block lg:empty:hidden"
                />
            </template>
        </ListHeader>

        <!-- A wrapper, because the scroll component renders invisible markers before
             and after its list: as items of this column each would add its own gap. -->
        <div v-if="sections.length > 0">
            <InfiniteScroll data="entries" class="flex flex-col" preserve-url>
                <!-- Large screens show a board with drag and drop, small ones the list by priority. -->
                <TaskBoard
                    v-if="isLargeScreen"
                    :tasks="entries.data"
                    :highlighted-task-id="highlightedTaskId"
                    headings-target="#task-board-headings"
                    @edit="editor.openEditor"
                />

                <template v-else>
                    <section
                        v-for="section in sections"
                        :key="section.title"
                        class="[&+section]:mt-6"
                        :aria-label="section.title"
                    >
                        <h2
                            class="band-type flex items-center gap-2 border-b border-hairline pb-2"
                        >
                            <ImportantDot v-if="section.isHighPriority" />
                            {{ section.title }}
                        </h2>
                        <ul class="mt-3 flex flex-col gap-3">
                            <li v-for="task in section.tasks" :key="task.id">
                                <TaskCard
                                    :task="task"
                                    :highlighted="task.id === highlightedTaskId"
                                    shows-stage
                                    @edit="editor.openEditor"
                                />
                            </li>
                        </ul>
                    </section>
                </template>

                <template #loading>
                    <div
                        class="mt-6 flex items-center justify-center gap-3 py-4 text-muted-foreground"
                    >
                        <ThinkingOrb state="searching" />
                        <span class="band-type">{{ t('Loading more') }}</span>
                    </div>
                </template>
            </InfiniteScroll>
        </div>

        <EmptyState
            v-else-if="isFiltered"
            :title="t('Nothing found')"
            :description="
                t(
                    'No task matches these filters. Change them or show all tasks again.',
                )
            "
        >
            <Button
                variant="outline"
                class="band-type mt-2 h-11 border-input bg-transparent px-4"
                @click="clearFilters"
            >
                {{ t('Show all') }}
            </Button>
        </EmptyState>

        <EmptyState
            v-else
            :title="t('No tasks yet')"
            :description="
                t(
                    'Record a note and say “task”, or name a due date. It shows up here by priority.',
                )
            "
        />
    </div>

    <TaskEditor v-model:open="isEditorOpen" :task="editedTask" />
</template>
