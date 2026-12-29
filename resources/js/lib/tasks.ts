import { router } from '@inertiajs/vue3';
import { daysFromToday } from '@/lib/dates';
import { changing, changingEntries, without } from '@/lib/entries';
import { destroy, update } from '@/routes/tasks';
import {
    destroy as reopen,
    store as complete,
} from '@/routes/tasks/completion';
import { store as storeNote } from '@/routes/tasks/note';
import { update as updateStage } from '@/routes/tasks/stage';
import type { Task, TaskFormData, TaskStage } from '@/types';

/** How many days ahead an open task counts as "due soon". */
const DUE_SOON_DAYS = 3;

/** How pressing an open task is: due today or overdue, due within three days, or neither. */
export type DueUrgency = 'late' | 'soon' | 'calm';

/** A quiet tint for each urgency: red for late, yellow for soon. */
export const DUE_TINTS: Record<DueUrgency, string> = {
    late: 'border-danger/40 bg-[color-mix(in_oklab,var(--danger)_7%,var(--card))] dark:bg-[color-mix(in_oklab,var(--signal)_11%,var(--card))]',
    soon: 'border-amber-400/50 bg-[color-mix(in_oklab,var(--color-amber-400)_12%,var(--card))] dark:bg-[color-mix(in_oklab,var(--color-amber-400)_14%,var(--card))]',
    calm: 'border-border bg-card',
};

/** A done task or one without a due date is never pressing. */
export function dueUrgencyOf(task: Task): DueUrgency {
    if (task.completed_at !== null || task.due_date === null) {
        return 'calm';
    }

    const daysLeft = daysFromToday(task.due_date);

    if (daysLeft <= 0) {
        return 'late';
    }

    return daysLeft <= DUE_SOON_DAYS ? 'soon' : 'calm';
}

export function toFormData(task: Task): TaskFormData {
    return {
        title: task.title,
        content: task.content,
        is_important: task.is_important,
        due_date: task.due_date,
    };
}

export function toggleImportant(task: Task): void {
    const changes = { is_important: !task.is_important };

    router.put(
        update.url(task.id),
        { ...toFormData(task), ...changes },
        changingEntries(changing(task, changes)),
    );
}

export function toggleCompleted(task: Task): void {
    const route = task.completed_at ? reopen(task.id) : complete(task.id);
    const completedAt = task.completed_at ? null : new Date().toISOString();

    router.visit(route.url, {
        method: route.method,
        ...changingEntries(changing(task, { completed_at: completedAt })),
    });
}

/** The column of the board a task stands in. */
export function stageOf(task: Task): TaskStage {
    if (task.completed_at !== null) {
        return 'done';
    }

    return task.started_at === null ? 'todo' : 'in_progress';
}

/** What moving to a column changes on a task, the same as MoveTaskAction on the server. */
function movedTo(task: Task, stage: TaskStage): Partial<Task> {
    const now = new Date().toISOString();

    if (stage === 'todo') {
        return { started_at: null, completed_at: null };
    }

    return stage === 'in_progress'
        ? { started_at: task.started_at ?? now, completed_at: null }
        : { completed_at: task.completed_at ?? now };
}

export function moveTask(task: Task, stage: TaskStage): void {
    if (stageOf(task) === stage) {
        return;
    }

    router.put(
        updateStage.url(task.id),
        { stage },
        changingEntries(changing(task, movedTo(task, stage))),
    );
}

/** The task becomes a note; the server then opens the notes, where its card pulses. */
export function convertToNote(task: Task, onConverted?: () => void): void {
    router.post(storeNote.url(task.id), {}, { onSuccess: onConverted });
}

export function deleteTask(task: Task, onDeleted: () => void): void {
    router.delete(destroy.url(task.id), {
        ...changingEntries(without(task)),
        onSuccess: onDeleted,
    });
}
