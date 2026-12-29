<script setup lang="ts">
import { Head, InfiniteScroll } from '@inertiajs/vue3';
import { LayoutGrid, List } from '@lucide/vue';
import { useLocalStorage } from '@vueuse/core';
import { computed } from 'vue';
import EmptyState from '@/components/notes/EmptyState.vue';
import NoteCard from '@/components/notes/NoteCard.vue';
import NoteEditor from '@/components/notes/NoteEditor.vue';
import ListHeader from '@/components/notes/ListHeader.vue';
import ThinkingOrb from '@/components/ThinkingOrb.vue';
import { Button } from '@/components/ui/button';
import { useEntryFilters } from '@/composables/useEntryFilters';
import { useEntryEditor } from '@/composables/useEntryEditor';
import { useHighlightedEntry } from '@/composables/useHighlightedEntry';
import { useTranslation } from '@/composables/useTranslation';
import { index } from '@/routes/notes';
import type { ListFilters, Note, ScrollList } from '@/types';

interface Props {
    /** The notes, newest first. More load as the user scrolls. */
    entries: ScrollList<Note>;
    /** How many notes the user has, whatever the filters. */
    total: number;
    filters: ListFilters;
}

const props = defineProps<Props>();

const { t } = useTranslation();
const { highlightedId } = useHighlightedEntry();
const highlightedNoteId = computed(() => highlightedId('note'));
const editor = useEntryEditor<Note>();
const { isOpen: isEditorOpen, editedEntry: editedNote } = editor;

const { search, isFiltered, changeFilters, clearFilters } = useEntryFilters(
    () => props.filters,
    (query) => index.url(undefined, { query }),
);
/** Large screens show the notes as a grid or as a list; the choice stays on this device. */
const layout = useLocalStorage<'grid' | 'list'>('notes-layout', 'grid');
const isList = computed(() => layout.value === 'list');
const layoutOptions = computed(() => [
    { value: 'grid' as const, icon: LayoutGrid, label: t('Show as grid') },
    { value: 'list' as const, icon: List, label: t('Show as list') },
]);

const noteCount = computed(() =>
    props.total === 1 ? t('1 note') : t(':count notes', { count: props.total }),
);
</script>

<template>
    <Head :title="t('Notes')" />

    <div class="flex flex-col gap-5">
        <ListHeader
            v-model:search="search"
            :title="t('Notes')"
            :readout="noteCount"
            :filters="filters"
            :is-filtered="isFiltered"
            :search-label="t('Search notes')"
            show-important
            @change="changeFilters"
            @clear="clearFilters"
            @write="editor.openEditor()"
        >
            <!-- Only large screens have a grid; a phone always shows the list. -->
            <template #tools>
                <div
                    class="flex h-11 border border-input bg-card"
                    role="group"
                    :aria-label="t('Layout')"
                >
                    <!-- The negative margins lay the buttons over the frame, so the chosen one fills it flush. -->
                    <button
                        v-for="option in layoutOptions"
                        :key="option.value"
                        type="button"
                        class="-my-px flex h-11 w-11 items-center justify-center transition-colors duration-200 first:-ml-px last:-mr-px lg:cursor-pointer"
                        :class="
                            layout === option.value
                                ? 'bg-primary text-primary-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        :aria-pressed="layout === option.value"
                        :aria-label="option.label"
                        :title="option.label"
                        @click="layout = option.value"
                    >
                        <component
                            :is="option.icon"
                            class="size-4"
                            aria-hidden="true"
                        />
                    </button>
                </div>
            </template>
        </ListHeader>

        <!-- A wrapper, because the scroll component renders invisible markers before
             and after its list: as items of this column each would add its own gap. -->
        <div v-if="entries.data.length > 0">
            <InfiniteScroll
                data="entries"
                as="ul"
                class="flex flex-col gap-3"
                :class="{
                    'lg:grid lg:grid-cols-2 lg:gap-5 xl:grid-cols-3': !isList,
                }"
                preserve-url
            >
                <li v-for="note in entries.data" :key="note.id">
                    <NoteCard
                        :note="note"
                        :highlighted="note.id === highlightedNoteId"
                        @edit="editor.openEditor"
                    />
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
        </div>

        <EmptyState
            v-else-if="isFiltered"
            :title="t('Nothing found')"
            :description="
                t(
                    'No note matches these filters. Change them or show all notes again.',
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
            :title="t('Nothing here yet')"
            :description="
                t(
                    'Tap the microphone below and say what is on your mind. It lands here as a note.',
                )
            "
        />
    </div>

    <NoteEditor v-model:open="isEditorOpen" :note="editedNote" />
</template>
