import { onBeforeUnmount, ref } from 'vue';
import { useTranslation } from '@/composables/useTranslation';
import { HttpError, sendRequest } from '@/lib/http';
import * as noteSolutions from '@/routes/notes/solutions';
import { destroy } from '@/routes/solutions';
import { store as storeMessage } from '@/routes/solutions/messages';
import * as taskSolutions from '@/routes/tasks/solutions';
import type { EntryKind, Solution } from '@/types';

const POLL_INTERVAL_MS = 2500;

/** A note and a task each have their solutions under their own address. */
const SOLUTION_ROUTES = { note: noteSolutions, task: taskSolutions };

/** The note or task whose solutions are shown. A note and a task can share an ID. */
interface SolvedEntry {
    kind: EntryKind;
    id: number;
}

/** True while Claude works on the solution itself or on a reply in its chat. */
export function isWaitingForClaude(solution: Solution): boolean {
    return (
        solution.status === 'searching' ||
        solution.messages.some((message) => message.status === 'searching')
    );
}

/**
 * The solutions of one note or task. A search runs on the server's queue, so after
 * asking for one this checks back until Claude has finished.
 */
export function useSolutions() {
    const { t } = useTranslation();
    const solutions = ref<Solution[]>([]);
    const errorMessage = ref('');
    const isStarting = ref(false);

    let entry: SolvedEntry | null = null;
    let pollTimer: number | undefined;

    async function loadSolutions(kind: EntryKind, id: number): Promise<void> {
        stopWatching();
        entry = { kind, id };
        solutions.value = [];
        errorMessage.value = '';

        await refresh();
    }

    async function refresh(): Promise<void> {
        if (entry === null) {
            return;
        }

        const requestedFor = entry;
        const loaded = await sendRequest<Solution[]>(
            'GET',
            SOLUTION_ROUTES[requestedFor.kind].index.url(requestedFor.id),
        ).catch(() => null);

        // The user may have opened another entry while this was on its way.
        if (loaded === null || requestedFor !== entry) {
            return;
        }

        solutions.value = loaded;
        watchWhileSearching();
    }

    function watchWhileSearching(): void {
        window.clearTimeout(pollTimer);

        if (solutions.value.some(isWaitingForClaude)) {
            pollTimer = window.setTimeout(refresh, POLL_INTERVAL_MS);
        }
    }

    async function findSolution(): Promise<void> {
        if (entry === null) {
            return;
        }

        errorMessage.value = '';
        isStarting.value = true;

        try {
            const solution = await sendRequest<Solution>(
                'POST',
                SOLUTION_ROUTES[entry.kind].store.url(entry.id),
            );

            solutions.value = [solution, ...solutions.value];
            watchWhileSearching();
        } catch (error) {
            errorMessage.value = describe(error);
        } finally {
            isStarting.value = false;
        }
    }

    /**
     * Send a follow-up question to the chat of a solution. Resolves to true
     * when it was accepted, so the form knows whether to clear its field.
     */
    async function askFollowUp(
        solution: Solution,
        question: string,
    ): Promise<boolean> {
        errorMessage.value = '';
        isStarting.value = true;

        try {
            const updated = await sendRequest<Solution>(
                'POST',
                storeMessage.url(solution.id),
                questionForm(question),
            );
            solutions.value = solutions.value.map((known) =>
                known.id === updated.id ? updated : known,
            );
            watchWhileSearching();

            return true;
        } catch (error) {
            errorMessage.value = describe(error);

            return false;
        } finally {
            isStarting.value = false;
        }
    }

    function questionForm(question: string): FormData {
        const form = new FormData();
        form.set('content', question);

        return form;
    }

    async function deleteSolution(solution: Solution): Promise<void> {
        await sendRequest('DELETE', destroy.url(solution.id)).catch(() => null);
        await refresh();
    }

    function describe(error: unknown): string {
        if (error instanceof HttpError && error.validationMessage) {
            return error.validationMessage;
        }

        if (!(error instanceof HttpError) || error.status !== 429) {
            return t('The search could not be started. Please try again.');
        }

        // The per-minute limit frees up within a minute; the daily cap only tomorrow.
        return (error.retryAfterSeconds ?? 0) > 60
            ? t(
                  'You have used all searches and questions for today. Try again tomorrow.',
              )
            : t('That was a lot of searches. Wait a minute, then try again.');
    }

    function stopWatching(): void {
        window.clearTimeout(pollTimer);
        entry = null;
    }

    onBeforeUnmount(stopWatching);

    return {
        solutions,
        errorMessage,
        isStarting,
        loadSolutions,
        findSolution,
        askFollowUp,
        deleteSolution,
        stopWatching,
    };
}
