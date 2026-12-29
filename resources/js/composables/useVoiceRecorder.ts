import { router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';
import { toast } from 'vue-sonner';
import { useHighlightedEntry } from '@/composables/useHighlightedEntry';
import { useTranslation } from '@/composables/useTranslation';
import { formatDueDate, todayLocal } from '@/lib/dates';
import { HttpError, sendRequest } from '@/lib/http';
import { index as notesIndex } from '@/routes/notes';
import { show, store } from '@/routes/recordings';
import { index as tasksIndex } from '@/routes/tasks';
import type { EntryKind, Note, Recording, Task } from '@/types';

/**
 * idle → requesting → recording → uploading → writing → idle; any step can end in `error`.
 */
export type RecorderStatus =
    | 'idle'
    | 'requesting'
    | 'recording'
    | 'uploading'
    | 'writing'
    | 'error';

/** Chrome, Firefox and Edge record WebM, Safari records MP4. */
const RECORDING_FORMATS = [
    { mimeType: 'audio/webm;codecs=opus', extension: 'webm' },
    { mimeType: 'audio/webm', extension: 'webm' },
    { mimeType: 'audio/mp4', extension: 'mp4' },
    { mimeType: 'audio/ogg;codecs=opus', extension: 'ogg' },
];

/** Speech stays clear at this bitrate and two minutes stay under 500 KB. */
const AUDIO_BITS_PER_SECOND = 32_000;
/** The loudness meter: how many readings it keeps and how often it takes one. */
const LEVEL_COUNT = 48;
const LEVEL_INTERVAL_MS = 60;
/** Speech rarely fills the whole range, so quiet voices are lifted to be seen. */
const LEVEL_GAIN = 3.2;
const SHORTEST_RECORDING_MS = 600;
const TOO_MANY_REQUESTS = 429;
const POLL_INTERVAL_MS = 1000;
const LONGEST_WAIT_MS = 3 * 60 * 1000;

function pickRecordingFormat() {
    return RECORDING_FORMATS.find((format) =>
        MediaRecorder.isTypeSupported(format.mimeType),
    );
}

function canRecord(): boolean {
    return (
        typeof MediaRecorder !== 'undefined' &&
        navigator.mediaDevices?.getUserMedia !== undefined &&
        pickRecordingFormat() !== undefined
    );
}

export function useVoiceRecorder() {
    const page = usePage();
    const { t } = useTranslation();
    const { highlightEntry } = useHighlightedEntry();
    const status = ref<RecorderStatus>('idle');
    const errorMessage = ref('');
    /** Null while the recording is transcribed, then what the spoken command makes it. */
    const expectedKind = ref<EntryKind | null>(null);
    const elapsedSeconds = ref(0);
    /** The loudness of the last few seconds, oldest first, each from 0 to 1. */
    const levels = ref<number[]>(silence());
    const maxSeconds = computed(() => page.props.voice.maxRecordingSeconds);

    let microphone: MediaStream | null = null;
    let recorder: MediaRecorder | null = null;
    let recordedChunks: Blob[] = [];
    let startedAt = 0;
    let timer: number | undefined;
    let isDiscarded = false;
    let audioContext: AudioContext | null = null;
    let levelTimer: number | undefined;

    function silence(): number[] {
        return Array.from({ length: LEVEL_COUNT }, () => 0);
    }

    /** Listens along with the recorder, only to show that the microphone hears something. */
    function meterMicrophone(stream: MediaStream): void {
        if (typeof AudioContext === 'undefined') {
            return;
        }

        audioContext = new AudioContext();

        const analyser = audioContext.createAnalyser();
        const samples = new Uint8Array(analyser.fftSize);

        audioContext.createMediaStreamSource(stream).connect(analyser);
        levels.value = silence();
        levelTimer = window.setInterval(() => {
            analyser.getByteTimeDomainData(samples);
            levels.value = [...levels.value.slice(1), loudnessOf(samples)];
        }, LEVEL_INTERVAL_MS);
    }

    /** The root mean square of the wave around its middle (128), lifted and capped at 1. */
    function loudnessOf(samples: Uint8Array): number {
        const sumOfSquares = samples.reduce(
            (sum, sample) => sum + ((sample - 128) / 128) ** 2,
            0,
        );

        return Math.min(
            1,
            Math.sqrt(sumOfSquares / samples.length) * LEVEL_GAIN,
        );
    }

    async function startRecording(): Promise<void> {
        if (!canRecord()) {
            return showError(t('This browser cannot record audio.'));
        }

        status.value = 'requesting';

        try {
            microphone = await navigator.mediaDevices.getUserMedia({
                audio: true,
            });
        } catch {
            return showError(
                t(
                    'The microphone is blocked. Allow it in your browser to record.',
                ),
            );
        }

        captureMicrophone(microphone);
    }

    function captureMicrophone(stream: MediaStream): void {
        recordedChunks = [];
        isDiscarded = false;
        recorder = new MediaRecorder(stream, {
            mimeType: pickRecordingFormat()?.mimeType,
            audioBitsPerSecond: AUDIO_BITS_PER_SECOND,
        });
        recorder.ondataavailable = (event) => recordedChunks.push(event.data);
        recorder.onstop = finishRecording;
        recorder.start();
        meterMicrophone(stream);

        startedAt = Date.now();
        elapsedSeconds.value = 0;
        timer = window.setInterval(updateElapsedTime, 200);
        status.value = 'recording';
    }

    function updateElapsedTime(): void {
        elapsedSeconds.value = Math.floor((Date.now() - startedAt) / 1000);

        if (elapsedSeconds.value >= maxSeconds.value) {
            stopRecording();
        }
    }

    function stopRecording(): void {
        if (recorder?.state === 'recording') {
            recorder.stop();
        }
    }

    function cancelRecording(): void {
        isDiscarded = true;
        stopRecording();
    }

    function finishRecording(): void {
        const recordedMs = Date.now() - startedAt;

        releaseMicrophone();

        if (isDiscarded) {
            return reset();
        }

        if (recordedMs < SHORTEST_RECORDING_MS) {
            return showError(t('That was too short. Speak a little longer.'));
        }

        void uploadRecording(buildRecordingFile());
    }

    function buildRecordingFile(): File {
        const mimeType = recorder?.mimeType ?? '';
        const format = RECORDING_FORMATS.find((candidate) =>
            mimeType.startsWith(candidate.mimeType.split(';')[0]),
        );

        return new File(
            recordedChunks,
            `recording.${format?.extension ?? 'webm'}`,
            { type: mimeType },
        );
    }

    async function uploadRecording(audio: File): Promise<void> {
        if (audio.size > page.props.voice.maxUploadKilobytes * 1024) {
            return showError(t('The recording is too long. Keep it shorter.'));
        }

        status.value = 'uploading';

        const form = new FormData();
        form.append('audio', audio);
        form.append('recorded_on', todayLocal());

        try {
            const recording = await sendRequest<Recording>(
                'POST',
                store.url(),
                form,
            );

            expectedKind.value = recording.expected_kind;
            status.value = 'writing';
            showResult(await waitUntilProcessed(recording));
        } catch (error) {
            showError(describe(error));
        }
    }

    /** The queue transcribes and writes the note. Ask until it is done. */
    async function waitUntilProcessed(
        recording: Recording,
    ): Promise<Recording> {
        const giveUpAt = Date.now() + LONGEST_WAIT_MS;

        while (recording.status === 'processing' && Date.now() < giveUpAt) {
            await new Promise((resolve) =>
                setTimeout(resolve, POLL_INTERVAL_MS),
            );
            recording = await sendRequest<Recording>(
                'GET',
                show.url(recording.id),
            );
            expectedKind.value = recording.expected_kind;
        }

        return recording;
    }

    function showResult(recording: Recording): void {
        if (
            recording.status !== 'completed' ||
            recording.kind === null ||
            recording.entry === null
        ) {
            return showError(
                recording.message ??
                    t(
                        'This is taking longer than usual. Your note will appear once it is ready.',
                    ),
            );
        }

        const announce = recording.needs_attention
            ? toast.warning
            : toast.success;

        announce(recording.message ?? '', {
            description: dueDateOf(recording.entry),
        });
        highlightEntry(recording.kind, recording.entry.id);
        reset();
        openListOf(recording.kind);
    }

    /** "Due tomorrow" or "Due Fri 18 Dec" for a task with a due date, so the user sees what Claude understood. */
    function dueDateOf(entry: Note | Task): string | undefined {
        return 'due_date' in entry && entry.due_date
            ? t('Due :date', { date: formatDueDate(entry.due_date) })
            : undefined;
    }

    /**
     * Opens the tab of the new entry with its list fresh, after dropping prefetched copies that lack it.
     */
    function openListOf(kind: EntryKind): void {
        router.flushAll();
        router.visit(kind === 'task' ? tasksIndex.url() : notesIndex.url(), {
            reset: ['entries'],
            preserveScroll: false,
            preserveState: false,
        });
    }

    function describe(error: unknown): string {
        if (!(error instanceof HttpError)) {
            return t('You seem to be offline. Please try again.');
        }

        if (error.validationMessage) {
            return error.validationMessage;
        }

        return error.status === TOO_MANY_REQUESTS
            ? t('That was a lot of recordings. Wait a minute, then try again.')
            : t('The recording could not be saved. Please try again.');
    }

    function releaseMicrophone(): void {
        window.clearInterval(timer);
        window.clearInterval(levelTimer);
        void audioContext?.close();
        audioContext = null;
        microphone?.getTracks().forEach((track) => track.stop());
        microphone = null;
    }

    function showError(message: string): void {
        errorMessage.value = message;
        status.value = 'error';
    }

    function reset(): void {
        errorMessage.value = '';
        expectedKind.value = null;
        elapsedSeconds.value = 0;
        status.value = 'idle';
    }

    onBeforeUnmount(() => {
        isDiscarded = true;
        stopRecording();
        releaseMicrophone();
    });

    return {
        status,
        errorMessage,
        expectedKind,
        elapsedSeconds,
        maxSeconds,
        levels,
        startRecording,
        stopRecording,
        cancelRecording,
        dismissError: reset,
    };
}
