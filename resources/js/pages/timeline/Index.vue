<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/notes/EmptyState.vue';
import PageTitle from '@/components/notes/PageTitle.vue';
import TimelineFilterBar from '@/components/timeline/TimelineFilterBar.vue';
import TimelineTask from '@/components/timeline/TimelineTask.vue';
import UserAvatar from '@/components/UserAvatar.vue';
import { useTranslation } from '@/composables/useTranslation';
import {
    calendarWeekOf,
    formatDayMonth,
    shiftDay,
    todayLocal,
} from '@/lib/dates';
import { index } from '@/routes/timeline';
import type {
    Task,
    TimelineFilters,
    TimelinePerson,
    TimelineUser,
} from '@/types';

/**
 * Everyone's tasks by due date: one lane per user, one column per week.
 */
interface Props {
    /** The Monday of the first week on screen, YYYY-MM-DD. */
    from: string;
    /** How many weeks are on screen. */
    weeks: number;
    filters: TimelineFilters;
    /** Everyone the timeline can be narrowed to, by name. */
    people: TimelinePerson[];
    /** The users with a task due in these weeks, by name. */
    users: TimelineUser[];
}

const props = defineProps<Props>();

const { t } = useTranslation();

setLayoutProps({ wide: true });

const today = todayLocal();

const columns = computed(() =>
    Array.from({ length: props.weeks }, (_, week) => {
        const start = shiftDay(props.from, week * 7);
        const end = shiftDay(start, 6);

        return {
            start,
            end,
            number: calendarWeekOf(start),
            isCurrent: start <= today && today <= end,
        };
    }),
);

const isFiltered = computed(
    () =>
        props.filters.users.length > 0 ||
        props.filters.important ||
        props.filters.open,
);

/** Each user's tasks split into the weeks on screen; days compare as YYYY-MM-DD strings. */
const lanes = computed(() =>
    props.users.map((user) => ({
        user,
        weeks: columns.value.map((column) =>
            user.tasks.filter(
                (task: Task) =>
                    task.due_date !== null &&
                    task.due_date >= column.start &&
                    task.due_date <= column.end,
            ),
        ),
    })),
);

const dueCount = computed(() => {
    const count = props.users.reduce((sum, user) => sum + user.tasks.length, 0);

    return count === 1 ? t('1 task due') : t(':count tasks due', { count });
});

const showsCurrentWeek = computed(() =>
    columns.value.some((column) => column.isCurrent),
);

const rangeLabel = computed(
    () =>
        `${formatDayMonth(props.from)} – ${formatDayMonth(shiftDay(props.from, props.weeks * 7 - 1))}`,
);

/** The address of the timeline; only what narrows it goes into the query. */
function timelineUrl(
    from: string | undefined,
    filters: TimelineFilters,
): string {
    return index.url(undefined, {
        query: {
            from,
            users: filters.users.length > 0 ? filters.users : undefined,
            important: filters.important ? 1 : undefined,
            open: filters.open ? 1 : undefined,
        },
    });
}

function weeksUrl(from?: string): string {
    return timelineUrl(from, props.filters);
}

function applyFilters(filters: TimelineFilters): void {
    router.get(
        timelineUrl(props.from, filters),
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function changeFilters(changes: Partial<TimelineFilters>): void {
    applyFilters({ ...props.filters, ...changes });
}

function togglePerson(id: number): void {
    const users = props.filters.users.includes(id)
        ? props.filters.users.filter((userId) => userId !== id)
        : [...props.filters.users, id];

    changeFilters({ users });
}

function clearFilters(): void {
    applyFilters({ users: [], important: false, open: false });
}
</script>

<template>
    <Head :title="t('Timeline')" />

    <div class="flex flex-col gap-6">
        <PageTitle :title="t('Timeline')" :readout="dueCount" />

        <!-- The page stays mounted when the weeks change (preserve-state), so the title does not animate in again. -->
        <nav
            class="flex items-center justify-between border-y border-hairline"
            :aria-label="t('Weeks')"
        >
            <Link
                :href="weeksUrl(shiftDay(from, -7))"
                class="flex size-11 items-center justify-center transition-colors duration-200 lg:hover:bg-accent"
                :aria-label="t('Previous week')"
                preserve-scroll
                preserve-state
            >
                <ChevronLeft class="size-5" aria-hidden="true" />
            </Link>
            <div class="flex items-center gap-4">
                <h2 class="band-type" aria-live="polite">{{ rangeLabel }}</h2>
                <Link
                    v-if="!showsCurrentWeek"
                    :href="weeksUrl()"
                    class="readout flex min-h-11 items-center text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                    preserve-scroll
                    preserve-state
                >
                    {{ t('This week') }}
                </Link>
            </div>
            <Link
                :href="weeksUrl(shiftDay(from, 7))"
                class="flex size-11 items-center justify-center transition-colors duration-200 lg:hover:bg-accent"
                :aria-label="t('Next week')"
                preserve-scroll
                preserve-state
            >
                <ChevronRight class="size-5" aria-hidden="true" />
            </Link>
        </nav>

        <TimelineFilterBar
            :filters="filters"
            :people="people"
            :is-filtered="isFiltered"
            @change="changeFilters"
            @toggle-person="togglePerson"
            @clear="clearFilters"
        />

        <!-- Four week columns, as many as ListTimelineAction::WEEKS sends. -->
        <div v-if="lanes.length > 0" class="flex flex-col">
            <!-- Wide screens: the weeks head the columns; phones name the week above its tasks. -->
            <div
                class="hidden border-b border-hairline pb-2 lg:grid lg:grid-cols-[13rem_repeat(4,minmax(0,1fr))] lg:gap-x-4"
                aria-hidden="true"
            >
                <span></span>
                <span
                    v-for="column in columns"
                    :key="column.start"
                    class="band-type flex items-center gap-1.5"
                    :class="
                        column.isCurrent
                            ? 'text-foreground'
                            : 'text-muted-foreground'
                    "
                >
                    <span
                        class="text-signal"
                        :class="column.isCurrent ? 'opacity-100' : 'opacity-0'"
                        >✦</span
                    >
                    {{ t('CW') }} {{ column.number }}
                    <span class="readout">{{
                        formatDayMonth(column.start)
                    }}</span>
                </span>
            </div>

            <section
                v-for="lane in lanes"
                :key="lane.user.id"
                class="flex flex-col gap-3 border-b border-border py-5 lg:grid lg:grid-cols-[13rem_repeat(4,minmax(0,1fr))] lg:items-start lg:gap-x-4"
                :aria-label="lane.user.name"
            >
                <header
                    class="flex min-w-0 items-center gap-3 lg:sticky lg:top-24"
                >
                    <UserAvatar :user="lane.user" class="size-10" />
                    <div class="min-w-0">
                        <h3 class="truncate font-title text-base">
                            {{ lane.user.name }}
                        </h3>
                        <p class="readout text-muted-foreground">
                            {{
                                lane.user.tasks.length === 1
                                    ? t('1 task due')
                                    : t(':count tasks due', {
                                          count: lane.user.tasks.length,
                                      })
                            }}
                        </p>
                    </div>
                </header>

                <div
                    v-for="(tasks, week) in lane.weeks"
                    :key="columns[week].start"
                    class="flex flex-col gap-2"
                    :class="{ 'hidden lg:flex': tasks.length === 0 }"
                >
                    <h4 class="band-type text-muted-foreground lg:sr-only">
                        {{
                            t('Calendar week :week', {
                                week: columns[week].number,
                            })
                        }}
                        <span class="readout">
                            {{ formatDayMonth(columns[week].start) }} –
                            {{ formatDayMonth(columns[week].end) }}
                        </span>
                    </h4>
                    <ul class="flex flex-col gap-2">
                        <li v-for="task in tasks" :key="task.id">
                            <TimelineTask :task="task" />
                        </li>
                    </ul>
                </div>
            </section>
        </div>

        <EmptyState
            v-else-if="isFiltered"
            :title="t('Nothing found')"
            :description="
                t(
                    'No task matches these filters. Change them or show all tasks again.',
                )
            "
        >
            <button
                type="button"
                class="band-type flex min-h-11 items-center underline-offset-4 hover:underline lg:cursor-pointer"
                @click="clearFilters"
            >
                {{ t('Show all') }}
            </button>
        </EmptyState>

        <EmptyState
            v-else
            :title="t('Nothing due')"
            :description="t('No task of any user is due in these weeks.')"
        >
            <Link
                v-if="!showsCurrentWeek"
                :href="weeksUrl()"
                class="band-type flex min-h-11 items-center underline-offset-4 hover:underline"
            >
                {{ t('Back to this week') }}
            </Link>
        </EmptyState>
    </div>
</template>
