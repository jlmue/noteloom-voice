<script setup lang="ts">
import { CalendarPlus, Check } from '@lucide/vue';
import { computed } from 'vue';
import EntryCard from '@/components/notes/EntryCard.vue';
import DueDateChip from '@/components/tasks/DueDateChip.vue';
import { useTranslation } from '@/composables/useTranslation';
import { formatShortDate } from '@/lib/dates';
import {
    DUE_TINTS,
    deleteTask,
    dueUrgencyOf,
    stageOf,
    toggleCompleted,
    toggleImportant,
} from '@/lib/tasks';
import type { Task } from '@/types';

interface Props {
    task: Task;
    /** Set for the task that was just created: the card pulses in green once, so the eye finds it. */
    highlighted?: boolean;
    /** For the narrow columns of the board: the due date comes as clock and day only. */
    dense?: boolean;
    /** For the list on small screens, which has no "In progress" column: says so on the card. */
    showsStage?: boolean;
}

const props = withDefaults(defineProps<Props>(), { highlighted: false });

const { t } = useTranslation();

const emit = defineEmits<{
    edit: [task: Task];
}>();

const isCompleted = computed(() => props.task.completed_at !== null);

/**
 * A quiet tint of the whole card for an open task that needs attention:
 * red when it is due today or overdue, yellow when it is due within three days.
 */
const cardTint = computed(() => DUE_TINTS[dueUrgencyOf(props.task)]);

// The created date shares the row with the due date, so it leaves the time out.
const createdLabel = computed(() =>
    props.task.created_at ? formatShortDate(props.task.created_at) : '',
);
</script>

<template>
    <EntryCard
        kind="task"
        :entry="task"
        :highlighted="highlighted"
        :tint="cardTint"
        :completed="isCompleted"
        @edit="emit('edit', task)"
        @toggle-important="toggleImportant(task)"
        @delete="(done) => deleteTask(task, done)"
    >
        <template #lead>
            <button
                type="button"
                class="group/done flex size-11 shrink-0 items-center justify-center pt-1 lg:cursor-pointer"
                role="checkbox"
                :aria-checked="isCompleted"
                :aria-label="t('“:title” is done', { title: task.title })"
                @click="toggleCompleted(task)"
            >
                <span
                    class="flex size-5 items-center justify-center border transition-colors duration-200"
                    :class="
                        isCompleted
                            ? 'border-foreground bg-foreground text-background'
                            : 'border-input bg-card lg:group-hover/done:border-foreground'
                    "
                >
                    <Check
                        v-if="isCompleted"
                        class="size-3.5"
                        aria-hidden="true"
                    />
                </span>
            </button>
        </template>

        <template #meta>
            <span
                v-if="showsStage && stageOf(task) === 'in_progress'"
                class="readout border border-foreground px-1.5 py-0.5 whitespace-nowrap"
            >
                {{ t('In progress') }}
            </span>

            <!-- The calendar-plus icon tells "created" from "due". -->
            <span
                v-if="task.created_at"
                class="readout flex items-center gap-1.5 whitespace-nowrap text-muted-foreground"
            >
                <CalendarPlus class="size-3.5" aria-hidden="true" />
                <span class="sr-only">{{ t('Created') }}</span>
                {{ createdLabel }}
            </span>

            <DueDateChip v-if="task.due_date" :task="task" :compact="dense" />
        </template>

        <!-- Room for one more action of the page, such as moving a task on the board. -->
        <template v-if="$slots.actions" #actions>
            <slot name="actions" />
        </template>
    </EntryCard>
</template>
