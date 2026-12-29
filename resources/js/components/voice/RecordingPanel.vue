<script setup lang="ts">
import { Check, Square } from '@lucide/vue';
import type { OrbState } from 'thinking-orbs/engine';
import { computed } from 'vue';
import ThinkingOrb from '@/components/ThinkingOrb.vue';
import { useTranslation } from '@/composables/useTranslation';
import type { RecorderStatus } from '@/composables/useVoiceRecorder';
import { formatDuration } from '@/lib/dates';
import type { EntryKind } from '@/types';

/**
 * What the dock shows while a recording becomes a note: the time and voice, then its steps or why it failed.
 */
interface Props {
    status: RecorderStatus;
    elapsedSeconds: number;
    maxSeconds: number;
    /** The loudness of the last few seconds, oldest first, each from 0 to 1. */
    levels: number[];
    errorMessage: string;
    /** Null while the recording is transcribed, then whether a note or a task is written. */
    expectedKind: EntryKind | null;
}

const props = defineProps<Props>();

defineEmits<{ stop: []; discard: []; dismiss: []; retry: [] }>();

const { t } = useTranslation();

/** From here on the time left is shown in red. */
const LAST_SECONDS = 10;

const isRecording = computed(() => props.status === 'recording');
const secondsLeft = computed(() =>
    Math.max(0, props.maxSeconds - props.elapsedSeconds),
);
const isEnding = computed(() => secondsLeft.value <= LAST_SECONDS);
const progress = computed(
    () => `${Math.min(100, (props.elapsedSeconds / props.maxSeconds) * 100)}%`,
);

/** What a spoken word does to the note, shown as a small legend. */
const commands = computed(() => [
    { word: t('“important”'), effect: t('marks it') },
    { word: t('“task”'), effect: t('makes it a task') },
    { word: t('“by Friday”'), effect: t('sets the due date') },
]);

/** The way of a recording, so the wait has a visible end. */
const STEP_ORDER: RecorderStatus[] = ['recording', 'uploading', 'writing'];
const steps = computed(() => {
    const current = STEP_ORDER.indexOf(props.status);

    return [t('Recorded'), t('Sent'), t('Written')].map((label, index) => ({
        label,
        isDone: index < current,
        isCurrent: index === current,
    }));
});

/** First the transcript, then the note or task the spoken command asked for. */
const writingLabel = computed(() => {
    if (props.expectedKind === 'task') {
        return t('Writing your task');
    }

    return props.expectedKind === 'note'
        ? t('Writing your note')
        : t('Transcribing your recording');
});

const waiting = computed<
    Partial<Record<RecorderStatus, { orb: OrbState; label: string }>>
>(() => ({
    requesting: { orb: 'listening', label: t('Waiting for the microphone') },
    uploading: { orb: 'weaving', label: t('Sending your recording') },
    writing: { orb: 'composing', label: writingLabel.value },
}));
const waitingStep = computed(() => waiting.value[props.status]);

const QUIET_ACTION =
    'band-type flex h-12 items-center justify-center border border-band-foreground/25 px-5 whitespace-nowrap text-band-muted transition-colors duration-200 hover:border-band-foreground/60 hover:text-band-foreground focus-visible:outline-band-foreground lg:cursor-pointer';
</script>

<template>
    <!-- While the microphone is on, the page steps back: a recording is the one thing happening. -->
    <div
        v-if="isRecording || status === 'requesting'"
        class="fixed inset-0 -z-10 animate-in bg-black/60 backdrop-blur-[3px] duration-300 fade-in dark:bg-black/40"
        aria-hidden="true"
    ></div>

    <section
        class="mx-auto flex max-w-2xl animate-rise flex-col border-b border-hairline bg-band lg:absolute lg:top-full lg:left-1/2 lg:w-[30rem] lg:-translate-x-1/2 lg:border-x lg:border-band-foreground/20 lg:shadow-[0_24px_60px_-12px_rgb(0_0_0/0.55)]"
        aria-live="polite"
    >
        <template v-if="isRecording">
            <header
                class="flex items-center justify-between px-6 pt-5 lg:px-8 lg:pt-6"
            >
                <p class="band-type flex items-center gap-2.5">
                    <span class="relative flex size-2" aria-hidden="true">
                        <span
                            class="absolute inline-flex size-full animate-ping rounded-full bg-signal opacity-70 [animation-duration:1.6s] motion-reduce:hidden"
                        ></span>
                        <span
                            class="relative inline-flex size-full rounded-full bg-signal"
                        ></span>
                    </span>
                    {{ t('Listening') }}
                </p>
                <p
                    class="readout transition-colors duration-300"
                    :class="isEnding ? 'text-signal' : 'text-band-muted'"
                >
                    {{ t(':time left', { time: formatDuration(secondsLeft) }) }}
                </p>
            </header>

            <!-- The time is the one large thing; a screen reader gets it from the stop button instead. -->
            <p
                class="px-6 pt-5 text-center font-display text-6xl leading-none tabular-nums lg:px-8 lg:pt-6 lg:text-7xl"
                aria-hidden="true"
            >
                {{ formatDuration(elapsedSeconds) }}
            </p>

            <!-- The voice of the last seconds: proof that the microphone hears. -->
            <div
                class="mx-6 mt-5 flex h-10 items-center justify-between lg:mx-8 lg:mt-6"
                aria-hidden="true"
            >
                <span
                    v-for="(level, index) in levels"
                    :key="index"
                    class="w-[3px] shrink-0 bg-band-foreground transition-[height] duration-100 ease-out"
                    :style="{
                        height: `${Math.max(6, level * 100)}%`,
                        opacity: 0.25 + (index / levels.length) * 0.75,
                    }"
                ></span>
            </div>

            <!-- How much of the longest recording is used up. -->
            <div class="mx-6 mt-5 h-px bg-band-foreground/15 lg:mx-8 lg:mt-6">
                <div
                    class="h-px transition-[width,background-color] duration-300 ease-linear"
                    :class="isEnding ? 'bg-signal' : 'bg-band-foreground'"
                    :style="{ width: progress }"
                ></div>
            </div>

            <dl
                class="grid grid-cols-3 gap-3 px-6 pt-5 text-center lg:px-8 lg:pt-6"
            >
                <div
                    v-for="command in commands"
                    :key="command.word"
                    class="flex flex-col gap-1"
                >
                    <dt class="font-title text-sm whitespace-nowrap">
                        {{ command.word }}
                    </dt>
                    <dd class="text-xs text-band-muted">
                        {{ command.effect }}
                    </dd>
                </div>
            </dl>

            <div class="grid grid-cols-[auto_1fr] gap-3 p-6 lg:p-8">
                <button
                    type="button"
                    :class="QUIET_ACTION"
                    @click="$emit('discard')"
                >
                    {{ t('Discard') }}
                </button>
                <button
                    type="button"
                    class="band-type flex h-12 items-center justify-center gap-3 bg-signal px-5 whitespace-nowrap text-white transition-colors duration-200 hover:bg-signal/85 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-band-foreground lg:cursor-pointer"
                    :aria-label="t('Stop and save the recording')"
                    @click="$emit('stop')"
                >
                    <Square class="size-3.5 fill-current" aria-hidden="true" />
                    {{ t('Save') }}
                    <kbd
                        class="readout ml-1 hidden size-5 items-center justify-center border border-current/40 lg:flex"
                        aria-hidden="true"
                        >R</kbd
                    >
                </button>
            </div>
        </template>

        <template v-else-if="waitingStep">
            <div
                class="flex flex-col items-center gap-4 px-6 pt-8 pb-2 text-center lg:px-8"
            >
                <ThinkingOrb :state="waitingStep.orb" :size="64" />
                <p class="font-title text-lg">{{ waitingStep.label }}</p>
                <p
                    v-if="status !== 'requesting'"
                    class="max-w-xs text-sm text-band-muted"
                >
                    {{
                        t(
                            'This takes a few seconds. You can go on working meanwhile.',
                        )
                    }}
                </p>
            </div>

            <!-- Each step is as wide as its word needs and they share what is
                 left: a long word such as "Aufgenommen" keeps its tick. -->
            <ol v-if="status !== 'requesting'" class="flex gap-2 p-6 lg:p-8">
                <li
                    v-for="step in steps"
                    :key="step.label"
                    class="band-type flex flex-auto flex-col gap-2 border-t pt-2.5 text-left text-[0.625rem] tracking-[0.1em] transition-colors duration-300 sm:text-xs sm:tracking-[0.16em]"
                    :class="
                        step.isDone || step.isCurrent
                            ? 'border-band-foreground text-band-foreground'
                            : 'border-band-foreground/20 text-band-muted/60'
                    "
                    :aria-current="step.isCurrent ? 'step' : undefined"
                >
                    <span class="flex items-center gap-1.5 whitespace-nowrap">
                        <Check
                            v-if="step.isDone"
                            class="size-3 shrink-0"
                            aria-hidden="true"
                        />
                        {{ step.label }}
                    </span>
                </li>
            </ol>
            <div v-else class="pb-6"></div>
        </template>

        <template v-else-if="status === 'error'">
            <div class="flex flex-col gap-3 px-6 pt-6 lg:px-8 lg:pt-8">
                <p class="band-type text-signal">{{ t('Not saved') }}</p>
                <p class="font-title text-lg leading-snug" role="alert">
                    {{ errorMessage }}
                </p>
            </div>
            <div class="grid grid-cols-[auto_1fr] gap-3 p-6 lg:p-8">
                <button
                    type="button"
                    :class="QUIET_ACTION"
                    @click="$emit('dismiss')"
                >
                    {{ t('Dismiss') }}
                </button>
                <button
                    type="button"
                    class="band-type flex h-12 items-center justify-center bg-band-foreground px-5 text-band transition-colors duration-200 hover:bg-band-foreground/85 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-band-foreground lg:cursor-pointer"
                    @click="$emit('retry')"
                >
                    {{ t('Record again') }}
                </button>
            </div>
        </template>
    </section>
</template>
