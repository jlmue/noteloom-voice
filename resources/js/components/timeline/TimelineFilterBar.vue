<script setup lang="ts">
import { CircleDashed, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import ImportantDot from '@/components/notes/ImportantDot.vue';
import UserAvatar from '@/components/UserAvatar.vue';
import { useTranslation } from '@/composables/useTranslation';
import type { TimelineFilters, TimelinePerson } from '@/types';

/**
 * The filters above the timeline: whose lanes, important tasks only, tasks not yet done only.
 */
interface Props {
    filters: TimelineFilters;
    people: TimelinePerson[];
    /** Whether any filter narrows the timeline; then "Show all" is offered. */
    isFiltered: boolean;
}

const props = defineProps<Props>();

interface Emits {
    (e: 'change', changes: Partial<TimelineFilters>): void;
    (e: 'togglePerson', id: number): void;
    (e: 'clear'): void;
}

const emit = defineEmits<Emits>();

const { t } = useTranslation();

function isChosen(id: number): boolean {
    return props.filters.users.includes(id);
}

/** A chosen portrait wears a dark ring; under the pointer an unchosen one previews it in grey. */
function portraitClasses(id: number): string {
    return isChosen(id)
        ? 'ring-2 ring-foreground ring-offset-2 ring-offset-background'
        : 'ring-[3px] ring-background hover:ring-2 hover:ring-hairline hover:ring-offset-2 hover:ring-offset-background focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background';
}

/** The name beside the portraits: who is hovered or focused, else who is chosen, else everyone. */
const hoveredName = ref<string | null>(null);

const peopleLabel = computed(() => {
    const chosenNames = props.people
        .filter((person) => props.filters.users.includes(person.id))
        .map((person) => person.name);

    return (
        hoveredName.value ??
        (chosenNames.length > 0 ? chosenNames.join(', ') : t('Everyone'))
    );
});

const TOGGLE =
    'band-type flex h-11 shrink-0 items-center gap-2 border px-3 whitespace-nowrap transition-colors duration-200 lg:cursor-pointer lg:px-4';
const TOGGLE_ON = 'border-foreground bg-primary text-primary-foreground';
const TOGGLE_OFF =
    'border-input bg-card text-muted-foreground hover:text-foreground lg:hover:border-hairline';
</script>

<template>
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:gap-2">
        <!-- Overlapping portraits, each a toggle, each lying over its right neighbour; only the ring changes.
             With many people the row scrolls sideways and never pushes the filters out.
             The button is opaque: a silhouette's own background is translucent, and its neighbour would show through. -->
        <div class="flex min-w-0 items-center gap-1">
            <div
                class="-my-2 -ml-2 flex min-w-0 items-center overflow-x-auto py-2 pr-2 pl-2"
                role="group"
                :aria-label="t('People')"
            >
                <button
                    v-for="(person, position) in people"
                    :key="person.id"
                    type="button"
                    :style="{ zIndex: people.length - position }"
                    class="relative -ml-2 size-11 shrink-0 rounded-full bg-card transition-shadow duration-200 first:ml-0 focus-visible:outline-none lg:cursor-pointer"
                    :class="portraitClasses(person.id)"
                    :aria-pressed="isChosen(person.id)"
                    @mouseenter="hoveredName = person.name"
                    @mouseleave="hoveredName = null"
                    @focus="hoveredName = person.name"
                    @blur="hoveredName = null"
                    @click="emit('togglePerson', person.id)"
                >
                    <UserAvatar :user="person" class="size-full bg-card" />
                    <span class="sr-only">{{ person.name }}</span>
                </button>
            </div>
            <Transition
                mode="out-in"
                enter-active-class="transition-opacity duration-150 ease-out"
                leave-active-class="transition-opacity duration-100 ease-in"
                enter-from-class="opacity-0"
                leave-to-class="opacity-0"
            >
                <p
                    :key="peopleLabel"
                    class="readout max-w-40 shrink-0 truncate text-muted-foreground"
                    aria-hidden="true"
                >
                    {{ peopleLabel }}
                </p>
            </Transition>
        </div>

        <div
            class="flex flex-wrap items-center gap-2 lg:ml-auto lg:shrink-0 lg:flex-nowrap"
        >
            <button
                type="button"
                :class="[TOGGLE, filters.important ? TOGGLE_ON : TOGGLE_OFF]"
                :aria-pressed="filters.important"
                @click="emit('change', { important: !filters.important })"
            >
                <ImportantDot />
                {{ t('Important') }}
            </button>

            <button
                type="button"
                :class="[TOGGLE, filters.open ? TOGGLE_ON : TOGGLE_OFF]"
                :aria-pressed="filters.open"
                @click="emit('change', { open: !filters.open })"
            >
                <CircleDashed class="size-4 shrink-0" aria-hidden="true" />
                {{ t('Still due') }}
            </button>

            <button
                v-if="isFiltered"
                type="button"
                class="band-type ml-auto flex min-h-11 items-center gap-1.5 px-2 whitespace-nowrap text-muted-foreground transition-colors duration-200 hover:text-foreground lg:ml-0 lg:cursor-pointer"
                @click="emit('clear')"
            >
                <X class="size-3.5" aria-hidden="true" />
                {{ t('Show all') }}
            </button>
        </div>
    </div>
</template>
