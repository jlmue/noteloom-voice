<script setup lang="ts">
import { PenLine } from '@lucide/vue';
import EntryFilters from '@/components/notes/EntryFilters.vue';
import PageTitle from '@/components/notes/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/composables/useTranslation';
import type { ListFilters } from '@/types';

/**
 * The head of a list: the title scrolls away, the toolbar sticks below the 65px top bar.
 */
defineProps<{
    title: string;
    /** A measurement above the title, such as "8 notes". */
    readout: string;
    filters: ListFilters;
    isFiltered: boolean;
    searchLabel: string;
    showImportant?: boolean;
}>();

const search = defineModel<string>('search', { required: true });

const emit = defineEmits<{
    change: [changes: Partial<ListFilters>];
    clear: [];
    write: [];
}>();

const { t } = useTranslation();
</script>

<template>
    <!-- On a large screen the whole head stays fixed under the top bar: the
         count, the title, the toolbar and what a page adds below it. The
         padding and the equal negative margin give the band air above and
         below without moving anything on the page. -->
    <div
        class="flex flex-col gap-5 lg:sticky lg:top-[65px] lg:z-30 lg:-mx-8 lg:-my-4 lg:gap-6 lg:bg-background lg:px-8 lg:py-4"
    >
        <PageTitle :title="title" :readout="readout">
            <Button class="band-type h-11 gap-2 px-5" @click="emit('write')">
                <PenLine class="size-4" aria-hidden="true" />
                {{ t('Write') }}
            </Button>
        </PageTitle>

        <div class="flex flex-col gap-5 lg:gap-6">
            <EntryFilters
                v-model:search="search"
                :filters="filters"
                :is-filtered="isFiltered"
                :search-label="searchLabel"
                :show-important="showImportant"
                @change="emit('change', $event)"
                @clear="emit('clear')"
            >
                <template v-if="$slots.tools" #default>
                    <slot name="tools" />
                </template>
            </EntryFilters>

            <!-- What belongs to the fixed band of one page, such as the column names of the task board. -->
            <slot name="below" />
        </div>
    </div>
</template>
