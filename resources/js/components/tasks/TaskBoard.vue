<script setup lang="ts">
import { Play, Undo2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import TaskCard from '@/components/tasks/TaskCard.vue';
import { useTranslation } from '@/composables/useTranslation';
import { moveTask, stageOf } from '@/lib/tasks';
import type { Task, TaskStage } from '@/types';

/**
 * The task board for large screens; a card moves by drag or by keyboard through its footer button and checkbox.
 */
interface Props {
    /** In the order of the list: open by priority, then completed. */
    tasks: Task[];
    highlightedTaskId: number | null;
    /** CSS selector of the element in the fixed head of the page that takes the column names. */
    headingsTarget: string;
}

const props = defineProps<Props>();

const emit = defineEmits<{ edit: [task: Task] }>();

const { t } = useTranslation();

/**
 * The order of the server's list, kept here as well so a card lands in its
 * place right after a drop: important first, then the earliest due date.
 */
function byPriority(a: Task, b: Task): number {
    return (
        Number(b.is_important) - Number(a.is_important) ||
        (a.due_date ?? '9999').localeCompare(b.due_date ?? '9999') ||
        b.id - a.id
    );
}

/** Done tasks: the one completed last comes first. */
function byCompletion(a: Task, b: Task): number {
    return (b.completed_at ?? '').localeCompare(a.completed_at ?? '');
}

const columns = computed(() =>
    (
        [
            { stage: 'todo', title: t('To do') },
            { stage: 'in_progress', title: t('In progress') },
            { stage: 'done', title: t('Done') },
        ] satisfies { stage: TaskStage; title: string }[]
    ).map((column) => ({
        ...column,
        tasks: props.tasks
            .filter((task) => stageOf(task) === column.stage)
            .sort(column.stage === 'done' ? byCompletion : byPriority),
    })),
);

/** The card being dragged and the column it hovers over, for the drop mark. */
const draggedTask = ref<Task | null>(null);
const hoveredStage = ref<TaskStage | null>(null);

function startDragging(event: DragEvent, task: Task): void {
    draggedTask.value = task;

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        // Firefox only starts a drag that carries data.
        event.dataTransfer.setData('text/plain', task.title);
    }
}

function stopDragging(): void {
    draggedTask.value = null;
    hoveredStage.value = null;
}

function dropInto(stage: TaskStage): void {
    if (draggedTask.value) {
        moveTask(draggedTask.value, stage);
    }

    stopDragging();
}

function isDropTarget(stage: TaskStage): boolean {
    return (
        draggedTask.value !== null &&
        hoveredStage.value === stage &&
        stageOf(draggedTask.value) !== stage
    );
}
</script>

<template>
    <!-- The column names live in the fixed head of the page (see the tasks page),
         so they stay in view however far the cards scroll, also above a short
         column. The line above a name turns dark while a card is dragged over
         its column. -->
    <Teleport :to="headingsTarget" defer>
        <div class="grid grid-cols-3 gap-5" aria-hidden="true">
            <p
                v-for="column in columns"
                :key="column.stage"
                class="band-type flex items-baseline justify-between gap-2 border-t pt-4 transition-colors duration-200"
                :class="
                    isDropTarget(column.stage)
                        ? 'border-foreground'
                        : 'border-hairline'
                "
            >
                {{ column.title }}
                <span class="readout text-muted-foreground">{{
                    column.tasks.length
                }}</span>
            </p>
        </div>
    </Teleport>

    <div class="grid grid-cols-3 items-start gap-5">
        <section
            v-for="column in columns"
            :key="column.stage"
            class="flex min-h-64 flex-col"
            :data-stage="column.stage"
            @dragover.prevent="hoveredStage = column.stage"
            @drop.prevent="dropInto(column.stage)"
        >
            <!-- Screen readers get the name here, with the cards it belongs to. -->
            <h2 class="sr-only">
                {{ column.title }} ({{ column.tasks.length }})
            </h2>

            <ul class="flex flex-1 flex-col gap-4">
                <li
                    v-for="task in column.tasks"
                    :key="task.id"
                    class="cursor-grab transition-opacity duration-200 active:cursor-grabbing"
                    :class="{ 'opacity-40': draggedTask?.id === task.id }"
                    draggable="true"
                    @dragstart="startDragging($event, task)"
                    @dragend="stopDragging"
                >
                    <TaskCard
                        :task="task"
                        :highlighted="task.id === highlightedTaskId"
                        dense
                        @edit="emit('edit', $event)"
                    >
                        <template v-if="column.stage !== 'done'" #actions>
                            <button
                                type="button"
                                class="flex size-11 cursor-pointer items-center justify-center text-muted-foreground transition-colors duration-200 hover:text-foreground"
                                :aria-label="
                                    column.stage === 'todo'
                                        ? t('Start “:title”', {
                                              title: task.title,
                                          })
                                        : t('Move “:title” back to “To do”', {
                                              title: task.title,
                                          })
                                "
                                @click="
                                    moveTask(
                                        task,
                                        column.stage === 'todo'
                                            ? 'in_progress'
                                            : 'todo',
                                    )
                                "
                            >
                                <Play
                                    v-if="column.stage === 'todo'"
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                <Undo2
                                    v-else
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </button>
                        </template>
                    </TaskCard>
                </li>

                <!-- An empty column still shows where a card can be dropped. -->
                <li
                    v-if="column.tasks.length === 0"
                    class="flex flex-1 items-center justify-center border border-dashed border-hairline px-4 py-10 text-center text-sm text-muted-foreground"
                >
                    {{ t('Drag a task here') }}
                </li>
            </ul>
        </section>
    </div>
</template>
