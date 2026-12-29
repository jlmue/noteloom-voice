<script setup lang="ts">
import ImportantDot from '@/components/notes/ImportantDot.vue';
import { CalendarPlus, Search, X } from '@lucide/vue';
import ClaudeIcon from '@/components/ClaudeIcon.vue';
import { useTranslation } from '@/composables/useTranslation';
import type { ListFilters } from '@/types';

/**
 * The filters above a list of notes or tasks: two rows on a phone, one line on a large screen.
 */
defineProps<{
    filters: ListFilters;
    /** Whether any filter narrows the list; then "Show all" is offered. */
    isFiltered: boolean;
    /** Name of the search field for screen readers, for example "Search notes". */
    searchLabel: string;
    /** Notes can be narrowed to the important ones; tasks are grouped by priority anyway. */
    showImportant?: boolean;
}>();

const search = defineModel<string>('search', { required: true });

const emit = defineEmits<{
    change: [changes: Partial<ListFilters>];
    clear: [];
}>();

const { t } = useTranslation();

const TOGGLE_ON = 'border-foreground bg-primary text-primary-foreground';
const TOGGLE_OFF =
    'border-input bg-card text-muted-foreground hover:text-foreground lg:hover:border-hairline';

function changeDate(event: Event): void {
    emit('change', { date: (event.target as HTMLInputElement).value });
}
</script>

<template>
    <!-- minmax(0, …) lets the fields shrink, so a long label never pushes the row off the phone. -->
    <div
        class="grid grid-cols-[minmax(0,1fr)_auto] gap-x-2 gap-y-3 lg:flex lg:items-center lg:gap-2"
    >
        <div
            class="relative lg:min-w-40 lg:flex-1"
            :class="{ 'col-span-2': !showImportant }"
        >
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <label for="entry-search" class="sr-only">{{ searchLabel }}</label>
            <input
                id="entry-search"
                v-model="search"
                type="search"
                class="h-11 w-full border border-input bg-card pr-3 pl-9 text-base outline-none focus-visible:border-ring lg:transition-colors lg:duration-200 lg:hover:border-hairline lg:focus-visible:ring-1 lg:focus-visible:ring-ring"
                :placeholder="t('Search')"
                maxlength="100"
            />
        </div>

        <button
            v-if="showImportant"
            type="button"
            class="band-type flex h-11 items-center gap-2 border px-3 transition-colors duration-200 lg:order-1 lg:cursor-pointer lg:px-4"
            :class="filters.important ? TOGGLE_ON : TOGGLE_OFF"
            :aria-pressed="filters.important"
            @click="emit('change', { important: !filters.important })"
        >
            <ImportantDot />
            {{ t('Important') }}
        </button>

        <div class="relative lg:w-48">
            <!-- The same icon marks the created date on the cards. -->
            <CalendarPlus
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <input
                id="entry-date"
                type="date"
                class="h-11 w-full min-w-0 border bg-card pr-2 pl-9 text-base outline-none focus-visible:border-ring lg:cursor-pointer lg:text-sm lg:transition-colors lg:duration-200 lg:focus-visible:ring-1 lg:focus-visible:ring-ring"
                :class="
                    filters.date
                        ? 'border-foreground'
                        : 'border-input text-muted-foreground lg:hover:border-hairline'
                "
                :value="filters.date"
                @change="changeDate"
            />
            <!-- The name of the field sits in a notch of its frame, so it is
                 clear which date is meant without taking room from the row.
                 Its background is the page above the frame line and the field
                 below it, so no patch shows inside the field. -->
            <label
                for="entry-date"
                class="absolute -top-[5px] left-2 h-2.5 bg-[linear-gradient(to_bottom,var(--background)_60%,var(--card)_60%)] px-1 font-mono text-[0.625rem] leading-none tracking-wider text-muted-foreground uppercase"
            >
                {{ t('Created') }}
            </label>
        </div>

        <button
            type="button"
            class="band-type flex h-11 items-center gap-2 border px-3 whitespace-nowrap transition-colors duration-200 lg:cursor-pointer lg:px-4"
            :class="filters.solution ? TOGGLE_ON : TOGGLE_OFF"
            :aria-pressed="filters.solution"
            @click="emit('change', { solution: !filters.solution })"
        >
            <ClaudeIcon class="size-4 shrink-0" />
            {{ t('With solution') }}
        </button>

        <button
            v-if="isFiltered"
            type="button"
            class="band-type col-span-2 flex min-h-11 items-center gap-1.5 justify-self-end px-2 whitespace-nowrap text-muted-foreground transition-colors duration-200 hover:text-foreground lg:order-2 lg:cursor-pointer"
            @click="emit('clear')"
        >
            <X class="size-3.5" aria-hidden="true" />
            {{ t('Show all') }}
        </button>

        <div v-if="$slots.default" class="hidden lg:order-3 lg:flex">
            <slot />
        </div>
    </div>
</template>
