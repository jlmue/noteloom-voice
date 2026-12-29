import { router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import type { ComputedRef, Ref } from 'vue';
import { computed, ref, watch } from 'vue';
import type { ListFilters } from '@/types';

type FilterQuery = Record<string, string | number | undefined>;

export type UseEntryFiltersReturn = {
    /** What stands in the search field; the list follows a moment after typing. */
    search: Ref<string>;
    isFiltered: ComputedRef<boolean>;
    changeFilters: (changes: Partial<ListFilters>) => void;
    clearFilters: () => void;
};

const NO_FILTERS: ListFilters = {
    search: '',
    important: false,
    date: '',
    solution: false,
};

/** Only what narrows the list goes into the address. */
function toQuery(filters: ListFilters): FilterQuery {
    return {
        search: filters.search || undefined,
        important: filters.important ? 1 : undefined,
        date: filters.date || undefined,
        // "Written on this day" means the user's day, not the server's.
        timezone: filters.date
            ? Intl.DateTimeFormat().resolvedOptions().timeZone
            : undefined,
        solution: filters.solution ? 1 : undefined,
    };
}

/**
 * The filters of the notes list and of the task list. They live in the
 * address of the page, so a filtered list can be reloaded and shared.
 *
 * @param current The filters the server applied to the list on screen.
 * @param urlOf Builds the address of the list for the given query.
 */
export function useEntryFilters(
    current: () => ListFilters,
    urlOf: (query: FilterQuery) => string,
): UseEntryFiltersReturn {
    const search = ref(current().search);

    const isFiltered = computed(() => {
        const filters = current();

        return (
            filters.search !== '' ||
            filters.important ||
            filters.date !== '' ||
            filters.solution
        );
    });

    function applyFilters(filters: ListFilters): void {
        router.get(
            urlOf(toQuery(filters)),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function changeFilters(changes: Partial<ListFilters>): void {
        applyFilters({ ...current(), ...changes });
    }

    function clearFilters(): void {
        search.value = '';
        applyFilters(NO_FILTERS);
    }

    watch(
        search,
        useDebounceFn(() => {
            if (search.value.trim() !== current().search) {
                changeFilters({ search: search.value.trim() });
            }
        }, 300),
    );

    return { search, isFiltered, changeFilters, clearFilters };
}
