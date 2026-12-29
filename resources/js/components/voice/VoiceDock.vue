<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    ChartGantt,
    ListChecks,
    Mic,
    NotebookPen,
    Square,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted } from 'vue';
import DockTab from '@/components/voice/DockTab.vue';
import RecordingPanel from '@/components/voice/RecordingPanel.vue';
import { useTranslation } from '@/composables/useTranslation';
import { useVoiceRecorder } from '@/composables/useVoiceRecorder';
import type { RecorderStatus } from '@/composables/useVoiceRecorder';
import { formatDuration, todayLocal } from '@/lib/dates';
import { index as calendarIndex } from '@/routes/calendar';
import { index as notesIndex } from '@/routes/notes';
import { index as tasksIndex } from '@/routes/tasks';
import { index as timelineIndex } from '@/routes/timeline';

/**
 * The tabs and the record button: fixed to the bottom on a phone, the middle of the top bar from `lg`.
 */
const { t } = useTranslation();
const page = usePage();
const recorder = useVoiceRecorder();

const hasTaskDueToday = computed(() =>
    page.props.openDueDates.includes(todayLocal()),
);

/** Managers and superadmins get a fourth tab: everyone's due dates. */
const showsTimeline = computed(() => page.props.auth.can.viewTaskTimeline);

const status = computed(() => recorder.status.value);
const isRecording = computed(() => status.value === 'recording');
const canStart = computed(() => ['idle', 'error'].includes(status.value));

/** Where a pressed R means a letter or belongs to an open dialog or menu. */
const TYPING_TARGETS =
    'input, textarea, select, [contenteditable], [role="dialog"], [role="menu"]';

/** On a wide screen R starts and stops a recording, like the button next to its hint. */
function toggleWithKeyboard(event: KeyboardEvent): void {
    const hasModifier = event.metaKey || event.ctrlKey || event.altKey;

    if (event.key.toLowerCase() !== 'r' || event.repeat || hasModifier) {
        return;
    }

    if (
        !window.matchMedia('(min-width: 64rem)').matches ||
        (event.target as Element | null)?.closest?.(TYPING_TARGETS)
    ) {
        return;
    }

    if (isRecording.value) {
        recorder.stopRecording();
    } else if (canStart.value) {
        void recorder.startRecording();
    }
}

onMounted(() => window.addEventListener('keydown', toggleWithKeyboard));
onBeforeUnmount(() =>
    window.removeEventListener('keydown', toggleWithKeyboard),
);
</script>

<template>
    <div
        class="fixed inset-x-0 bottom-0 z-40 bg-band text-band-foreground lg:relative lg:inset-auto lg:z-auto lg:flex lg:h-16 lg:items-center"
    >
        <RecordingPanel
            v-if="status !== 'idle'"
            :status="status"
            :elapsed-seconds="recorder.elapsedSeconds.value"
            :max-seconds="recorder.maxSeconds.value"
            :levels="recorder.levels.value"
            :error-message="recorder.errorMessage.value"
            :expected-kind="recorder.expectedKind.value"
            @stop="recorder.stopRecording()"
            @discard="recorder.cancelRecording()"
            @dismiss="recorder.dismissError()"
            @retry="recorder.startRecording()"
        />

        <nav
            class="mx-auto grid max-w-2xl items-center pr-3 pb-[env(safe-area-inset-bottom)] lg:flex lg:max-w-none lg:pr-0 lg:pb-0"
            :class="
                showsTimeline
                    ? 'grid-cols-[1fr_1fr_1fr_1fr_auto]'
                    : 'grid-cols-[1fr_1fr_1fr_auto]'
            "
            :aria-label="t('Main')"
        >
            <DockTab
                :label="t('Notes')"
                :icon="NotebookPen"
                :href="notesIndex()"
            />
            <DockTab
                :label="t('Tasks')"
                :icon="ListChecks"
                :href="tasksIndex()"
                :notice="hasTaskDueToday ? t('Tasks are due today') : undefined"
            />
            <DockTab
                :label="t('Calendar')"
                :icon="CalendarDays"
                :href="calendarIndex()"
                :notice="hasTaskDueToday ? t('Tasks are due today') : undefined"
            />
            <DockTab
                v-if="showsTimeline"
                :label="t('Timeline')"
                :icon="ChartGantt"
                :href="timelineIndex()"
            />

            <!-- In the top bar a hairline sets the record button apart from the tabs. -->
            <div
                class="flex justify-center py-3 pl-1 lg:ml-2 lg:border-l lg:border-hairline lg:py-0 lg:pl-4 xl:ml-3 xl:pl-6"
            >
                <!-- Large screens: a framed control with its name and shortcut.
                     It has one fixed width, so the tabs beside it never move,
                     and while recording it shows the running time. -->
                <button
                    v-if="isRecording"
                    type="button"
                    class="flex size-14 items-center justify-center bg-signal text-white transition-transform duration-200 focus-visible:outline-band-foreground active:scale-95 lg:h-11 lg:w-38 lg:justify-between lg:px-3 lg:outline-offset-2 lg:transition-colors lg:hover:bg-signal/85 lg:active:scale-100 xl:w-48 xl:px-4"
                    :aria-label="t('Stop and save the recording')"
                    @click="recorder.stopRecording()"
                >
                    <span class="flex items-center gap-3">
                        <Square
                            class="size-5 fill-current lg:size-3.5"
                            aria-hidden="true"
                        />
                        <span class="band-type hidden lg:inline">{{
                            t('Stop')
                        }}</span>
                    </span>
                    <span class="readout hidden lg:inline" aria-hidden="true">{{
                        formatDuration(recorder.elapsedSeconds.value)
                    }}</span>
                </button>
                <button
                    v-else
                    type="button"
                    class="flex size-14 items-center justify-center bg-band-foreground text-band transition-[transform,opacity] duration-200 focus-visible:outline-band-foreground active:scale-95 disabled:opacity-40 lg:h-11 lg:w-38 lg:justify-between lg:border lg:border-band-foreground/35 lg:bg-transparent lg:px-3 lg:text-band-foreground lg:outline-offset-2 lg:transition-colors lg:hover:border-band-foreground lg:hover:bg-band-foreground lg:hover:text-band lg:active:scale-100 xl:w-48 xl:px-4"
                    :aria-label="t('Record a note')"
                    :disabled="!canStart"
                    @click="recorder.startRecording()"
                >
                    <span class="flex items-center gap-3">
                        <Mic class="size-6 lg:size-4" aria-hidden="true" />
                        <span class="band-type hidden lg:inline">{{
                            t('Record')
                        }}</span>
                    </span>
                    <kbd
                        class="readout hidden size-5 items-center justify-center border border-current/40 xl:flex"
                        aria-hidden="true"
                        >R</kbd
                    >
                </button>
            </div>
        </nav>
    </div>
</template>
