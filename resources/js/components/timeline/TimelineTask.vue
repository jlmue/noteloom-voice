<script setup lang="ts">
import { Check } from '@lucide/vue';
import { computed } from 'vue';
import ImportantDot from '@/components/notes/ImportantDot.vue';
import { useTranslation } from '@/composables/useTranslation';
import { formatDueDate } from '@/lib/dates';
import { DUE_TINTS, dueUrgencyOf } from '@/lib/tasks';
import type { Task } from '@/types';

/**
 * One task on the timeline: its due day and title, tinted like a task card.
 */
interface Props {
    task: Task;
}

const props = defineProps<Props>();

const { t } = useTranslation();

const isCompleted = computed(() => props.task.completed_at !== null);
const urgency = computed(() => dueUrgencyOf(props.task));
</script>

<template>
    <div
        class="flex flex-col gap-1 border px-3 py-2"
        :class="DUE_TINTS[urgency]"
    >
        <span
            class="readout flex items-center gap-1.5"
            :class="
                urgency === 'late' ? 'text-danger' : 'text-muted-foreground'
            "
        >
            <Check v-if="isCompleted" class="size-3.5" aria-hidden="true" />
            <span v-if="isCompleted" class="sr-only">{{ t('Done') }}</span>
            <span v-else-if="urgency === 'late'" class="sr-only">{{
                t('Overdue')
            }}</span>
            {{ formatDueDate(task.due_date ?? '') }}
        </span>
        <span
            class="flex items-start gap-2 text-sm leading-snug break-words"
            :class="{ 'text-muted-foreground line-through': isCompleted }"
        >
            <span
                v-if="task.is_important"
                class="flex h-lh shrink-0 items-center"
            >
                <ImportantDot />
            </span>
            <span v-if="task.is_important" class="sr-only">{{
                t('Important')
            }}</span>
            {{ task.title }}
        </span>
    </div>
</template>
