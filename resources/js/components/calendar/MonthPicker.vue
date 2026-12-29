<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { computed } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/composables/useTranslation';
import { monthNames } from '@/lib/dates';

/**
 * The month and the year above the calendar, each a button that jumps straight to another one.
 */
const props = defineProps<{
    /** The month on screen as YYYY-MM. */
    month: string;
}>();

const emit = defineEmits<{
    /** The month the user chose, as YYYY-MM. */
    select: [month: string];
}>();

const { t } = useTranslation();

/** The calendar accepts the months of these years (see IndexCalendarRequest). */
const FIRST_YEAR = 2000;
const LAST_YEAR = 2100;

/** A grid of three columns and four rows, for the months and for the years. */
const YEARS_SHOWN = 12;
const YEARS_BEFORE = 5;

const year = computed(() => Number(props.month.slice(0, 4)));
const monthNumber = computed(() => Number(props.month.slice(5, 7)));

const months = computed(() =>
    monthNames().map((name, index) => ({ number: index + 1, ...name })),
);

/** The years around the one on screen, kept inside what the calendar accepts. */
const years = computed(() => {
    const first = Math.min(
        Math.max(year.value - YEARS_BEFORE, FIRST_YEAR),
        LAST_YEAR - YEARS_SHOWN + 1,
    );

    return Array.from({ length: YEARS_SHOWN }, (_, index) => first + index);
});

function select(chosenYear: number, chosenMonth: number): void {
    emit('select', `${chosenYear}-${String(chosenMonth).padStart(2, '0')}`);
}

const TRIGGER =
    'group flex min-h-11 items-center gap-1 px-2 font-title text-lg transition-colors duration-200 hover:bg-accent data-[state=open]:bg-accent lg:cursor-pointer';
const CHOICE =
    'band-type min-h-11 cursor-pointer justify-center rounded-none px-1';
const CHOSEN = 'bg-primary text-primary-foreground focus:bg-primary/85';
</script>

<template>
    <span class="flex items-center">
        <DropdownMenu>
            <DropdownMenuTrigger
                :class="TRIGGER"
                :aria-label="t('Choose month')"
            >
                {{ months[monthNumber - 1].long }}
                <ChevronDown
                    class="size-3.5 text-muted-foreground transition-transform duration-200 group-data-[state=open]:rotate-180"
                    aria-hidden="true"
                />
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="start"
                class="grid w-60 grid-cols-3 gap-1"
            >
                <DropdownMenuItem
                    v-for="choice in months"
                    :key="choice.number"
                    :class="[
                        CHOICE,
                        { [CHOSEN]: choice.number === monthNumber },
                    ]"
                    :aria-label="choice.long"
                    :aria-current="
                        choice.number === monthNumber ? 'true' : undefined
                    "
                    @select="select(year, choice.number)"
                >
                    {{ choice.short }}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>

        <DropdownMenu>
            <DropdownMenuTrigger
                :class="TRIGGER"
                :aria-label="t('Choose year')"
            >
                {{ year }}
                <ChevronDown
                    class="size-3.5 text-muted-foreground transition-transform duration-200 group-data-[state=open]:rotate-180"
                    aria-hidden="true"
                />
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="start"
                class="grid w-60 grid-cols-3 gap-1"
            >
                <DropdownMenuItem
                    v-for="choice in years"
                    :key="choice"
                    :class="[CHOICE, { [CHOSEN]: choice === year }]"
                    :aria-current="choice === year ? 'true' : undefined"
                    @select="select(choice, monthNumber)"
                >
                    {{ choice }}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    </span>
</template>
