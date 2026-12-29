/**
 * What the lists of notes and of tasks share: both call their list `entries`.
 */
import type { ScrollList } from '@/types';

interface Entry {
    id: number;
}

/**
 * Visit options for a change to one entry: the server leaves the list out (`except`) and it is patched here.
 */
export function changingEntries<T extends Entry>(
    change: (entries: T[]) => T[],
) {
    return {
        preserveScroll: true,
        // Keeps what the page remembers, such as the day chosen in the calendar.
        preserveState: true,
        except: ['entries'],
        // Notes and Tasks both call their list `entries`. The calendar has no
        // such list: it gets its month of tasks fresh from the server.
        optimistic: (props: Record<string, unknown>) => {
            const entries = props.entries as ScrollList<T> | undefined;

            if (entries === undefined) {
                return;
            }

            return { entries: { ...entries, data: change(entries.data) } };
        },
    };
}

/** Apply changes to one entry of the list. */
export function changing<T extends Entry>(entry: T, changes: Partial<T>) {
    return (entries: T[]): T[] =>
        entries.map((listed) =>
            listed.id === entry.id ? { ...listed, ...changes } : listed,
        );
}

/** Take one entry out of the list: it was deleted, or it moved to the other tab. */
export function without<T extends Entry>(entry: T) {
    return (entries: T[]): T[] =>
        entries.filter((listed) => listed.id !== entry.id);
}
