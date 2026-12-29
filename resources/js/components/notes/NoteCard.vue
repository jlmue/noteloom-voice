<script setup lang="ts">
import { ListPlus, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import EntryCard from '@/components/notes/EntryCard.vue';
import { useTranslation } from '@/composables/useTranslation';
import { formatMoment, todayLocal } from '@/lib/dates';
import { convertToTask, deleteNote, toggleImportant } from '@/lib/notes';
import type { Note } from '@/types';

interface Props {
    note: Note;
    /** Set for the note that was just created: the card pulses in green once, so the eye finds it. */
    highlighted?: boolean;
}

const props = withDefaults(defineProps<Props>(), { highlighted: false });

const { t } = useTranslation();

const emit = defineEmits<{
    edit: [note: Note];
}>();

const createdLabel = computed(() =>
    props.note.created_at ? formatMoment(props.note.created_at) : '',
);

/** Making the note a task asks for a due date first, in the footer of the card. */
const isChoosingDueDate = ref(false);
const dueDate = ref('');

function addAsTask(): void {
    convertToTask(props.note, dueDate.value || null);
    isChoosingDueDate.value = false;
}
</script>

<template>
    <EntryCard
        kind="note"
        :entry="note"
        :highlighted="highlighted"
        :actions-hidden="isChoosingDueDate"
        @edit="emit('edit', note)"
        @toggle-important="toggleImportant(note)"
        @delete="(done) => deleteNote(note, done)"
    >
        <template #meta>
            <!-- The date makes room for the due-date form, so the row keeps its height. -->
            <span
                v-if="note.created_at"
                class="readout flex items-center gap-1.5 whitespace-nowrap text-muted-foreground"
                :class="{ hidden: isChoosingDueDate }"
            >
                {{ createdLabel }}
            </span>
        </template>

        <template #tools>
            <button
                v-if="!isChoosingDueDate"
                type="button"
                class="band-type flex min-h-11 items-center gap-1.5 px-3 whitespace-nowrap text-muted-foreground transition-colors duration-200 hover:text-foreground lg:cursor-pointer"
                :aria-label="t('Make “:title” a task', { title: note.title })"
                @click="isChoosingDueDate = true"
            >
                <!-- The label's letter-spacing trails its last letter; the icon moves back by it. -->
                {{ t('Task') }}
                <ListPlus class="-ml-[0.16em] size-4" aria-hidden="true" />
            </button>

            <form
                v-else
                class="flex items-center gap-1"
                @submit.prevent="addAsTask"
                @keydown.esc="isChoosingDueDate = false"
            >
                <!-- One field: the due date and, joined to it, the button that adds the task. -->
                <div
                    class="flex h-11 min-w-0 border border-input bg-card transition-colors duration-200 focus-within:border-foreground"
                >
                    <label class="sr-only" :for="`due-date-${note.id}`">{{
                        t('Due date, optional')
                    }}</label>
                    <input
                        :id="`due-date-${note.id}`"
                        v-model="dueDate"
                        v-focus
                        type="date"
                        class="h-full min-w-0 bg-transparent px-2 text-sm outline-none"
                        :min="todayLocal()"
                    />
                    <!-- The negative margins lay the button over the frame, so it closes the field flush.
                         Its focus ring is drawn inside it, where the frame cannot cut through. -->
                    <button
                        type="submit"
                        class="-my-px -mr-px flex w-11 shrink-0 items-center justify-center bg-primary text-primary-foreground focus-visible:-outline-offset-4 focus-visible:outline-primary-foreground lg:cursor-pointer lg:transition-colors lg:duration-200 lg:hover:bg-primary/85"
                        :aria-label="t('Add task')"
                        :title="t('Add task')"
                    >
                        <ListPlus class="size-4" aria-hidden="true" />
                    </button>
                </div>
                <button
                    type="button"
                    class="flex size-11 items-center justify-center text-muted-foreground transition-colors duration-200 hover:text-foreground lg:cursor-pointer"
                    :aria-label="t('Cancel')"
                    @click="isChoosingDueDate = false"
                >
                    <X class="size-4" aria-hidden="true" />
                </button>
            </form>
        </template>
    </EntryCard>
</template>
