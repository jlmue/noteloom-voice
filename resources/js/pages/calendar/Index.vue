<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Download, Plus } from '@lucide/vue';
import { useLocalStorage } from '@vueuse/core';
import { computed, ref, useTemplateRef, watch } from 'vue';
import CalendarDay from '@/components/calendar/CalendarDay.vue';
import MonthPicker from '@/components/calendar/MonthPicker.vue';
import EmptyState from '@/components/notes/EmptyState.vue';
import PageTitle from '@/components/notes/PageTitle.vue';
import TaskCard from '@/components/tasks/TaskCard.vue';
import TaskEditor from '@/components/tasks/TaskEditor.vue';
import { Button } from '@/components/ui/button';
import { useEntryEditor } from '@/composables/useEntryEditor';
import { useHighlightedEntry } from '@/composables/useHighlightedEntry';
import { useTranslation } from '@/composables/useTranslation';
import {
    calendarDays,
    calendarWeekOf,
    formatDay,
    formatMonth,
    localDayOf,
    shiftDay,
    shiftMonth,
    todayLocal,
    weekdayNames,
} from '@/lib/dates';
import { exportMethod as exportCalendar, index } from '@/routes/calendar';
import { index as tasksIndex } from '@/routes/tasks';
import type { Task } from '@/types';

interface Props {
    /** The month on screen as YYYY-MM. */
    month: string;
    /**
     * The tasks of this month and of the weeks it shares with its neighbours,
     * open and done.
     */
    tasks: Task[];
    /** Open tasks without a due date: they have no day to appear on. */
    unscheduledCount: number;
}

const props = defineProps<Props>();

const { t } = useTranslation();
const editor = useEntryEditor<Task>();
const { highlightedId } = useHighlightedEntry();
const { isOpen: isEditorOpen, editedEntry: editedTask } = editor;

/** How many days each arrow key moves through the month grid. */
const DAY_STEPS: Record<string, number> = {
    ArrowLeft: -1,
    ArrowRight: 1,
    ArrowUp: -7,
    ArrowDown: 7,
};

const grid = useTemplateRef<HTMLElement>('grid');

const today = todayLocal();
const days = computed(() => calendarDays(props.month));

/** Whether each week shows its number; the choice stays on this device. */
const showsWeeks = useLocalStorage('calendar-weeks', false);
const gridColumns = computed(() =>
    showsWeeks.value
        ? 'grid-cols-[2.25rem_repeat(7,minmax(0,1fr))]'
        : 'grid-cols-7',
);

/** The days in rows of seven, each with its calendar week. */
const weeks = computed(() =>
    Array.from({ length: days.value.length / 7 }, (_, row) => {
        const weekDays = days.value.slice(row * 7, row * 7 + 7);

        return { number: calendarWeekOf(weekDays[0]), days: weekDays };
    }),
);

const tasksByDay = computed(() => Object.groupBy(props.tasks, dayOf));

const selectedDay = ref(startingDay());
const selectedTasks = computed(() => tasksByDay.value[selectedDay.value] ?? []);

const dueCount = computed(() => {
    const count = props.tasks.filter((task) =>
        task.due_date?.startsWith(props.month),
    ).length;

    return count === 1 ? t('1 task due') : t(':count tasks due', { count });
});

/** A task sits on its due date. A done task without one sits on the day it was done. */
function dayOf(task: Task): string {
    return task.due_date ?? localDayOf(task.completed_at ?? '');
}

/** Today in the current month, the first day in any other month. */
function startingDay(): string {
    return today.startsWith(props.month) ? today : `${props.month}-01`;
}

function monthUrl(month: string): string {
    return index.url(undefined, { query: { month } });
}

/** Jump to a month chosen in the picker; the page stays in place like with the arrows. */
function openMonth(month: string): void {
    router.get(
        monthUrl(month),
        {},
        { preserveState: true, preserveScroll: true },
    );
}

/** The arrow keys carry the selection from the focused day to a neighbour on screen. */
function moveSelection(event: KeyboardEvent): void {
    const step = DAY_STEPS[event.key];
    const from = (event.target as HTMLElement).dataset.day;
    const day = step && from ? shiftDay(from, step) : '';

    if (!days.value.includes(day)) {
        return;
    }

    event.preventDefault();
    selectedDay.value = day;
    grid.value?.querySelector<HTMLElement>(`[data-day="${day}"]`)?.focus();
}

watch(
    () => props.month,
    () => (selectedDay.value = startingDay()),
);
</script>

<template>
    <Head :title="t('Calendar')" />

    <!-- Wide screens: the month on the left, the chosen day beside it. -->
    <div
        class="flex flex-col gap-5 lg:grid lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start lg:gap-x-10 lg:gap-y-8 xl:grid-cols-[minmax(0,1fr)_22rem]"
    >
        <PageTitle
            class="lg:col-span-2"
            :title="t('Calendar')"
            :readout="dueCount"
        >
            <div class="flex shrink-0 gap-2">
                <!-- Calendar weeks are a habit of some and noise for others, so they are a choice. -->
                <button
                    type="button"
                    class="band-type flex h-11 items-center border px-3 transition-colors duration-200 lg:cursor-pointer lg:px-4"
                    :class="
                        showsWeeks
                            ? 'border-foreground bg-primary text-primary-foreground'
                            : 'border-input bg-card text-muted-foreground hover:text-foreground lg:hover:border-hairline'
                    "
                    :aria-pressed="showsWeeks"
                    :aria-label="t('Show calendar weeks')"
                    :title="t('Show calendar weeks')"
                    @click="showsWeeks = !showsWeeks"
                >
                    {{ t('CW') }}
                </button>

                <!-- A plain link with "download": the answer is a file, not a page. -->
                <!-- Phones: the icon alone, the title needs the width. -->
                <Button
                    variant="outline"
                    class="band-type size-11 shrink-0 border-input bg-transparent sm:w-auto sm:px-4"
                    as-child
                >
                    <a :href="exportCalendar.url()" download>
                        <Download class="size-4" aria-hidden="true" />
                        <span class="sr-only sm:not-sr-only">{{
                            t('Export calendar')
                        }}</span>
                    </a>
                </Button>
            </div>
        </PageTitle>

        <div class="flex flex-col gap-5 lg:sticky lg:top-24">
            <!-- Wide screens: both arrows sit together, so paging needs no travel.
                 The page stays mounted when the month changes (preserve-state), so
                 only the month's content changes and the title does not animate in again. -->
            <nav
                class="flex items-center justify-between border-y border-hairline"
                :aria-label="t('Month')"
            >
                <Link
                    :href="monthUrl(shiftMonth(month, -1))"
                    class="flex size-11 items-center justify-center transition-colors duration-200 lg:order-2 lg:hover:bg-accent"
                    :aria-label="t('Previous month')"
                    preserve-scroll
                    preserve-state
                >
                    <ChevronLeft class="size-5" aria-hidden="true" />
                </Link>
                <!-- Month and year are buttons: each opens a grid to jump straight there. -->
                <h2 class="lg:order-1 lg:mr-auto" aria-live="polite">
                    <MonthPicker :month="month" @select="openMonth" />
                </h2>
                <Link
                    :href="monthUrl(shiftMonth(month, 1))"
                    class="flex size-11 items-center justify-center transition-colors duration-200 lg:order-3 lg:hover:bg-accent"
                    :aria-label="t('Next month')"
                    preserve-scroll
                    preserve-state
                >
                    <ChevronRight class="size-5" aria-hidden="true" />
                </Link>
            </nav>

            <div>
                <div class="grid" :class="gridColumns" aria-hidden="true">
                    <span v-if="showsWeeks"></span>
                    <span
                        v-for="weekday in weekdayNames()"
                        :key="weekday"
                        class="band-type pb-2 text-center text-muted-foreground lg:px-2 lg:text-left"
                    >
                        {{ weekday }}
                    </span>
                </div>
                <div
                    ref="grid"
                    class="grid border-t border-l border-border"
                    :class="gridColumns"
                    @keydown="moveSelection"
                >
                    <template v-for="week in weeks" :key="week.number">
                        <!-- The week's number stands in front of its Monday. -->
                        <span
                            v-if="showsWeeks"
                            class="readout flex flex-col items-center gap-0.5 border-r border-b border-border pt-2 text-muted-foreground"
                            :aria-label="
                                t('Calendar week :week', { week: week.number })
                            "
                        >
                            <span class="text-[0.625rem]" aria-hidden="true">{{
                                t('CW')
                            }}</span>
                            <span aria-hidden="true">{{ week.number }}</span>
                        </span>
                        <CalendarDay
                            v-for="day in week.days"
                            :key="day"
                            :day="day"
                            :tasks="tasksByDay[day] ?? []"
                            :is-today="day === today"
                            :is-selected="day === selectedDay"
                            :is-outside-month="!day.startsWith(month)"
                            @select="selectedDay = day"
                        />
                    </template>
                </div>
            </div>
        </div>

        <div class="flex flex-col gap-5 lg:sticky lg:top-24">
            <section class="flex flex-col gap-3" aria-live="polite">
                <!-- Wide screens: as tall as the month bar, so the two rules meet. -->
                <div
                    class="flex items-center justify-between gap-3 border-b border-hairline lg:box-content lg:h-11 lg:border-t"
                >
                    <h2 class="band-type">{{ formatDay(selectedDay) }}</h2>
                    <!-- A new task for this day: the editor opens with the day as its due date. -->
                    <button
                        type="button"
                        class="band-type flex h-11 items-center gap-2 pl-3 text-muted-foreground transition-colors duration-200 hover:text-foreground lg:cursor-pointer"
                        :aria-label="
                            t('New task for :day', {
                                day: formatDay(selectedDay),
                            })
                        "
                        @click="editor.openEditor()"
                    >
                        <Plus class="size-4" aria-hidden="true" />
                        {{ t('Task') }}
                    </button>
                </div>

                <ul v-if="selectedTasks.length > 0" class="flex flex-col gap-3">
                    <li v-for="task in selectedTasks" :key="task.id">
                        <TaskCard
                            :task="task"
                            :highlighted="task.id === highlightedId('task')"
                            @edit="editor.openEditor"
                        />
                    </li>
                </ul>
                <EmptyState
                    v-else
                    :title="t('Nothing due')"
                    :description="
                        t(
                            'No task is due or done on this day. Name a due date while recording and it shows up here.',
                        )
                    "
                />
            </section>

            <Link
                v-if="unscheduledCount > 0"
                :href="tasksIndex()"
                class="readout flex min-h-11 items-center text-muted-foreground underline-offset-4 hover:underline"
            >
                {{
                    unscheduledCount === 1
                        ? t('1 open task has no due date')
                        : t(':count open tasks have no due date', {
                              count: unscheduledCount,
                          })
                }}
            </Link>
        </div>
    </div>

    <TaskEditor
        v-model:open="isEditorOpen"
        :task="editedTask"
        :due-date="selectedDay"
    />
</template>
