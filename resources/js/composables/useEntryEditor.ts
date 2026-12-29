import { ref } from 'vue';
import type { Ref } from 'vue';

/**
 * The state of the editor sheet: closed, writing a new entry, or editing one.
 * A page edits one kind of entry: notes on Notes, tasks on Tasks and Calendar.
 */
export function useEntryEditor<T>() {
    const isOpen = ref(false);
    const editedEntry = ref<T | null>(null) as Ref<T | null>;

    function openEditor(entry: T | null = null): void {
        editedEntry.value = entry;
        isOpen.value = true;
    }

    return { isOpen, editedEntry, openEditor };
}
