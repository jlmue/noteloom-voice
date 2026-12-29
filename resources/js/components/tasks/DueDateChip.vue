<script setup lang="ts">
import { Clock } from '@lucide/vue';
import { computed } from 'vue';
import { useTranslation } from '@/composables/useTranslation';
import { formatDueDate, isOverdue } from '@/lib/dates';
import type { Task } from '@/types';

interface Props {
    task: Task;
    /** For the narrow columns of the board: only the clock and the day. */
    compact?: boolean;
}

const props = withDefaults(defineProps<Props>(), { compact: false });

const { t } = useTranslation();

const dueLabel = computed(() =>
    props.task.due_date ? formatDueDate(props.task.due_date) : '',
);

const isLate = computed(
    () =>
        props.task.due_date !== null &&
        props.task.completed_at === null &&
        isOverdue(props.task.due_date),
);
</script>

<template>
    <!-- The clock tells the due date from the created date beside it;
         red says "overdue" where the word is left out. -->
    <span
        class="readout inline-flex items-center gap-1.5 border px-1.5 py-0.5 whitespace-nowrap"
        :class="
            isLate
                ? 'border-danger text-danger'
                : 'border-border text-muted-foreground'
        "
    >
        <Clock class="size-3.5 shrink-0" aria-hidden="true" />
        <span :class="{ 'sr-only': compact }">{{
            isLate ? t('Overdue') : t('Due')
        }}</span>
        {{ dueLabel }}
    </span>
</template>
