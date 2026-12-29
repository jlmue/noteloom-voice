import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import type { EntryKind } from '@/types';

/**
 * The entry just created, named by kind and ID, so its card pulses once.
 */
interface HighlightedEntry {
    kind: EntryKind;
    id: number;
}

const highlightedEntry = ref<HighlightedEntry | null>(null);

function highlightEntry(kind: EntryKind, id: number): void {
    highlightedEntry.value = { kind, id };
}

/** The ID of the highlighted entry when it is of this kind, for the list of that kind. */
function highlightedId(kind: EntryKind): number | null {
    return highlightedEntry.value?.kind === kind
        ? highlightedEntry.value.id
        : null;
}

/** Called by the card when its pulse is over, so it does not run again on the next visit. */
function clearHighlight(): void {
    highlightedEntry.value = null;
}

export function useHighlightedEntry() {
    return { highlightedId, highlightEntry, clearHighlight };
}

/** The server names an entry it has just created by hand; that one is highlighted too. */
export function initializeCreatedEntryHighlight(): void {
    router.on('flash', (event) => {
        const created = (event as CustomEvent).detail?.flash?.createdEntry as
            | HighlightedEntry
            | undefined;

        if (created) {
            highlightEntry(created.kind, created.id);
        }
    });
}
