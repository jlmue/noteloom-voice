import { router } from '@inertiajs/vue3';
import { changing, changingEntries, without } from '@/lib/entries';
import { destroy, update } from '@/routes/notes';
import { store as storeTask } from '@/routes/notes/task';
import type { Note, NoteFormData } from '@/types';

export function toFormData(note: Note): NoteFormData {
    return {
        title: note.title,
        content: note.content,
        is_important: note.is_important,
    };
}

export function toggleImportant(note: Note): void {
    const changes = { is_important: !note.is_important };

    router.put(
        update.url(note.id),
        { ...toFormData(note), ...changes },
        changingEntries(changing(note, changes)),
    );
}

/** The note becomes a task; the server then opens the tasks, where its card pulses. */
export function convertToTask(
    note: Note,
    dueDate: string | null,
    onConverted?: () => void,
): void {
    router.post(
        storeTask.url(note.id),
        { due_date: dueDate },
        { onSuccess: onConverted },
    );
}

export function deleteNote(note: Note, onDeleted: () => void): void {
    router.delete(destroy.url(note.id), {
        ...changingEntries(without(note)),
        onSuccess: onDeleted,
    });
}
