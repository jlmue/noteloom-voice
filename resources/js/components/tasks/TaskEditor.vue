<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
import EntryEditor from '@/components/notes/EntryEditor.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/composables/useTranslation';
import { changing, changingEntries } from '@/lib/entries';
import { convertToNote, deleteTask, toFormData } from '@/lib/tasks';
import { store, update } from '@/routes/tasks';
import type { Task } from '@/types';

interface Props {
    /** The task to edit, or null to write a new one. */
    task: Task | null;
    /** The due date a new task starts with, as YYYY-MM-DD: the day chosen in the calendar. */
    dueDate?: string;
}

const props = withDefaults(defineProps<Props>(), { dueDate: '' });

const { t } = useTranslation();

const isOpen = defineModel<boolean>('open', { required: true });

// A date field holds text, so "no due date" is the empty string here.
const NEW_TASK = { title: '', content: '', is_important: false, due_date: '' };

const form = useForm({ ...NEW_TASK });

watch(isOpen, (opened) => {
    if (!opened) {
        return;
    }

    form.clearErrors();
    form.defaults(
        props.task
            ? { ...toFormData(props.task), due_date: props.task.due_date ?? '' }
            : { ...NEW_TASK, due_date: props.dueDate },
    );
    form.reset();
});

function closeEditor(): void {
    isOpen.value = false;
}

function saveTask(): void {
    // An empty date field means no due date.
    const changes = { ...form.data(), due_date: form.due_date || null };

    form.transform(() => changes);

    if (props.task === null) {
        // A new task is sorted in by priority, so the list starts over.
        // The page keeps what it remembers, such as the day chosen in the calendar.
        return form.post(store.url(), {
            preserveState: true,
            preserveScroll: true,
            onSuccess: closeEditor,
        });
    }

    form.put(update.url(props.task.id), {
        ...changingEntries(changing(props.task, changes)),
        onSuccess: closeEditor,
    });
}

function deleteEditedTask(done: () => void): void {
    if (props.task !== null) {
        deleteTask(props.task, done);
    }
}

function makeItANote(done: () => void): void {
    if (props.task !== null) {
        convertToNote(props.task, done);
    }
}
</script>

<template>
    <EntryEditor
        v-model:open="isOpen"
        v-model:title="form.title"
        v-model:content="form.content"
        v-model:important="form.is_important"
        kind="task"
        :entry-id="task?.id ?? null"
        :heading="task === null ? t('New task') : t('Edit task')"
        :errors="form.errors"
        @clear-error="form.clearErrors($event)"
        :processing="form.processing"
        :convert-label="t('Make it a note')"
        :can-convert="!form.isDirty"
        :has-changes="task !== null && form.isDirty"
        :created-at="task?.created_at"
        :saved-title="task?.title"
        @save="saveTask"
        @delete="deleteEditedTask"
        @convert="makeItANote"
    >
        <template #fields>
            <div class="grid animate-rise gap-2 lg:pt-3">
                <Label for="note-due-date" class="band-type text-xs">
                    {{ t('Due date') }}
                    <span
                        class="tracking-normal text-muted-foreground normal-case"
                        >{{ t('optional') }}</span
                    >
                </Label>
                <Input
                    id="note-due-date"
                    v-model="form.due_date"
                    type="date"
                    class="h-12 bg-card text-base"
                    :aria-invalid="!!form.errors.due_date"
                />
                <InputError :message="form.errors.due_date" />
            </div>
        </template>
    </EntryEditor>
</template>
