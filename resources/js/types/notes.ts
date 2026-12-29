/** The two kinds of entries, see app/Enums/EntryKindEnum.php. */
export type EntryKind = 'note' | 'task';

/** A note as the server sends it, see app/Http/Resources/NoteResource.php. */
export interface Note {
    id: number;
    title: string;
    content: string;
    is_important: boolean;
    created_at: string | null;
    /** Set once the note is in the archive: it was deleted. */
    archived_at: string | null;
}

/** A task as the server sends it, see app/Http/Resources/TaskResource.php. */
export interface Task {
    id: number;
    title: string;
    content: string;
    is_important: boolean;
    /** YYYY-MM-DD, or null for a task without a deadline. */
    due_date: string | null;
    /** Set while the task is in the "In progress" column of the board. */
    started_at: string | null;
    completed_at: string | null;
    created_at: string | null;
    /** Set once the task is in the archive: deleted, or finished a week ago. */
    archived_at: string | null;
}

/** What the server accepts when a note is created or changed. */
export interface NoteFormData {
    title: string;
    content: string;
    is_important: boolean;
}

/** What the server accepts when a task is created or changed. */
export interface TaskFormData extends NoteFormData {
    due_date: string | null;
}

/** How a list of notes or tasks is narrowed down. */
export interface ListFilters {
    search: string;
    important: boolean;
    /** The day the entries were written, `YYYY-MM-DD`, or empty for any day. */
    date: string;
    /** Only entries for which Claude has found a solution. */
    solution: boolean;
}

/** A list that grows page by page while the user scrolls, see <InfiniteScroll>. */
export interface ScrollList<T> {
    data: T[];
}

/** A solution Claude researched on the web, see app/Http/Resources/SolutionResource.php. */
export interface Solution {
    id: number;
    /** `searching` until the queue has finished the web search. */
    status: 'searching' | 'found' | 'failed';
    content: string | null;
    sources: SolutionSource[];
    /** The chat that follows the solution, oldest first. */
    messages: SolutionMessage[];
    created_at: string | null;
}

export interface SolutionSource {
    title: string;
    url: string;
}

/** One chat message under a solution, see app/Http/Resources/SolutionMessageResource.php. */
export interface SolutionMessage {
    id: number;
    role: 'user' | 'assistant';
    /** `searching` while Claude writes its reply. */
    status: 'searching' | 'found' | 'failed';
    content: string | null;
    sources: SolutionSource[];
    created_at: string | null;
}

/** How far a recording is on the queue, see app/Http/Resources/RecordingResource.php. */
export interface Recording {
    id: number;
    status: 'processing' | 'completed' | 'failed';
    /** What the spoken command makes it, null until the recording is transcribed. */
    expected_kind: EntryKind | null;
    /** Whether it became a note or a task, once completed. */
    kind: EntryKind | null;
    /** That note or task. A note and a task can share an ID, so read it with the kind. */
    entry: Note | Task | null;
    /** What to tell the user once it is completed or has failed. */
    message: string | null;
    /** True when the entry is only the raw transcript. */
    needs_attention: boolean;
}

/** The columns of the task board, see app/Enums/TaskStageEnum.php. */
export type TaskStage = 'todo' | 'in_progress' | 'done';
