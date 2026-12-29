<script setup lang="ts">
import ImportantDot from '@/components/notes/ImportantDot.vue';
import { computed } from 'vue';
import { useTranslation } from '@/composables/useTranslation';
import { formatDay, todayLocal } from '@/lib/dates';
import type { Task } from '@/types';

/**
 * One day of the month grid: marks for its tasks, or their titles where a wide screen has room.
 */
interface Props {
    /** The day as YYYY-MM-DD. */
    day: string;
    tasks: Task[];
    isToday: boolean;
    isSelected: boolean;
    /** A day of the month before or after, shown to fill the week. */
    isOutsideMonth: boolean;
}

const props = defineProps<Props>();

defineEmits<{ select: [] }>();

const { t } = useTranslation();

/** How many lines of titles a cell has room for on a wide screen. */
const TITLE_LINES = 3;

const openTasks = computed(() =>
    props.tasks.filter((task) => task.completed_at === null),
);

/** The orange dot: something important is still open on this day. */
const hasImportantTask = computed(() =>
    openTasks.value.some((task) => task.is_important),
);

/** The square: any other task, open or done. */
const hasOtherTask = computed(() =>
    props.tasks.some((task) => !task.is_important || task.completed_at),
);

/** The square is dark gray once the day has passed or nothing on it is open. */
const isSettled = computed(
    () => props.day < todayLocal() || openTasks.value.length === 0,
);

/** On the selected day the cell is dark, so the square takes the light colours. */
const squareColor = computed(() => {
    if (props.isSelected) {
        return isSettled.value
            ? 'bg-primary-foreground/60'
            : 'bg-primary-foreground';
    }

    return isSettled.value ? 'bg-muted-foreground' : 'bg-foreground';
});

/** The titles that fit: when there are too many, the last line counts the rest. */
const shownTasks = computed(() =>
    props.tasks.length > TITLE_LINES
        ? props.tasks.slice(0, TITLE_LINES - 1)
        : props.tasks,
);

const hiddenCount = computed(
    () => props.tasks.length - shownTasks.value.length,
);

/** Done titles and the count of the rest step back behind the open titles. */
const quietColor = computed(() =>
    props.isSelected ? 'text-primary-foreground/70' : 'text-muted-foreground',
);

const label = computed(() => {
    const count = props.tasks.length;
    const tasks = count === 1 ? t('1 task') : t(':count tasks', { count });

    return `${formatDay(props.day)}, ${tasks}`;
});
</script>

<template>
    <button
        type="button"
        class="flex aspect-square min-h-11 flex-col items-center justify-center gap-1 border-r border-b border-border transition-colors duration-200 lg:aspect-auto lg:h-24 lg:items-stretch lg:justify-start lg:p-2 lg:text-left lg:focus-visible:relative lg:focus-visible:z-10 2xl:h-28"
        :class="[
            isSelected
                ? 'bg-primary text-primary-foreground'
                : 'bg-card lg:hover:bg-accent',
            isOutsideMonth && !isSelected ? 'text-hairline' : '',
        ]"
        :data-day="day"
        :aria-label="label"
        :aria-pressed="isSelected"
        @click="$emit('select')"
    >
        <span
            class="readout"
            :class="isToday ? 'underline underline-offset-4' : ''"
        >
            {{ Number(day.slice(-2)) }}
        </span>
        <span
            class="flex h-2.5 items-center gap-0.5 lg:hidden"
            aria-hidden="true"
        >
            <ImportantDot v-if="hasImportantTask" class="size-1.5!" />
            <span
                v-if="hasOtherTask"
                class="size-1"
                :class="squareColor"
            ></span>
        </span>
        <span
            class="hidden min-w-0 flex-col text-xs leading-4 lg:flex"
            aria-hidden="true"
        >
            <span
                v-for="task in shownTasks"
                :key="task.id"
                class="flex items-center gap-1"
            >
                <ImportantDot
                    v-if="task.is_important && !task.completed_at"
                    class="size-1.5!"
                />
                <span
                    class="truncate"
                    :class="
                        task.completed_at ? [quietColor, 'line-through'] : ''
                    "
                >
                    {{ task.title }}
                </span>
            </span>
            <span v-if="hiddenCount > 0" class="readout" :class="quietColor">
                +{{ hiddenCount }}
            </span>
        </span>
    </button>
</template>
