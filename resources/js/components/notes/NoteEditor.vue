<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import EntryEditor from '@/components/notes/EntryEditor.vue';
import { useTranslation } from '@/composables/useTranslation';
import { changing, changingEntries } from '@/lib/entries';
import { convertToTask, deleteNote, toFormData } from '@/lib/notes';
import { store, update } from '@/routes/notes';
import type { Note, NoteFormData } from '@/types';

interface Props {
    /** The note to edit, or null to write a new one. */
    note: Note | null;
}

const props = defineProps<Props>();

const { t } = useTranslation();

const isOpen = defineModel<boolean>('open', { required: true });

const NEW_NOTE: NoteFormData = { title: '', content: '', is_important: false };

const form = useForm({ ...NEW_NOTE });

watch(isOpen, (opened) => {
    if (!opened) {
        return;
    }

    form.clearErrors();
    form.defaults(props.note ? toFormData(props.note) : { ...NEW_NOTE });
    form.reset();
});

function closeEditor(): void {
    isOpen.value = false;
}

function saveNote(): void {
    if (props.note === null) {
        // A new note belongs at the top, so the list starts over from there.
        return form.post(store.url(), { onSuccess: closeEditor });
    }

    form.put(update.url(props.note.id), {
        ...changingEntries(changing(props.note, form.data())),
        onSuccess: closeEditor,
    });
}

function deleteEditedNote(done: () => void): void {
    if (props.note !== null) {
        deleteNote(props.note, done);
    }
}

/** The due date can be set on the task afterwards. */
function makeItATask(done: () => void): void {
    if (props.note !== null) {
        convertToTask(props.note, null, done);
    }
}
</script>

<template>
    <EntryEditor
        v-model:open="isOpen"
        v-model:title="form.title"
        v-model:content="form.content"
        v-model:important="form.is_important"
        kind="note"
        :entry-id="note?.id ?? null"
        :heading="note === null ? t('New note') : t('Edit note')"
        :errors="form.errors"
        @clear-error="form.clearErrors($event)"
        :processing="form.processing"
        :convert-label="t('Make it a task')"
        :can-convert="!form.isDirty"
        :has-changes="note !== null && form.isDirty"
        :created-at="note?.created_at"
        :saved-title="note?.title"
        @save="saveNote"
        @delete="deleteEditedNote"
        @convert="makeItATask"
    />
</template>
