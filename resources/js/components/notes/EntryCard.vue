<script setup lang="ts">
import ConfirmDelete from '@/components/notes/ConfirmDelete.vue';
import ImportantDot from '@/components/notes/ImportantDot.vue';
import { Trash2 } from '@lucide/vue';
import { ref, useTemplateRef, watch } from 'vue';
import { useHighlightedEntry } from '@/composables/useHighlightedEntry';
import { useTranslation } from '@/composables/useTranslation';
import type { EntryKind } from '@/types';

/**
 * The card a note and a task share; NoteCard and TaskCard fill in what only their kind has.
 */
interface Props {
    kind: EntryKind;
    /** What a note and a task both have. */
    entry: {
        id: number;
        title: string;
        content: string;
        is_important: boolean;
    };
    /** Set for the entry that was just created: the card pulses in green once, so the eye finds it. */
    highlighted?: boolean;
    /** The colours of the frame and the ground. A task tints its card when it is due. */
    tint?: string;
    /** A task that is done: the title is struck through. */
    completed?: boolean;
    /** While the kind's own form fills the footer, the bin and the page's action make room. */
    actionsHidden?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    highlighted: false,
    tint: 'border-border bg-card',
    completed: false,
    actionsHidden: false,
});

const emit = defineEmits<{
    edit: [];
    toggleImportant: [];
    /** The card asks for its entry to be deleted; call `done` once it is gone. */
    delete: [done: () => void];
}>();

const slots = defineSlots<{
    /** Before the title, such as the checkbox of a task. */
    lead?(): unknown;
    /** The left of the footer: when it was written, when it is due. */
    meta?(): unknown;
    /** The kind's own action in the footer, such as making a note a task. */
    tools?(): unknown;
    /** Room for one more action of the page, such as moving a task on the board. */
    actions?(): unknown;
}>();

const { t } = useTranslation();
const { clearHighlight } = useHighlightedEntry();
const card = useTemplateRef<HTMLElement>('card');

// A new entry can land below the fold, for example at the end of a board column.
watch(
    () => props.highlighted,
    (isHighlighted) => {
        if (isHighlighted) {
            card.value?.scrollIntoView({
                block: 'nearest',
                behavior: 'smooth',
            });
        }
    },
    { immediate: true, flush: 'post' },
);

/** The pulse runs once; without this it would start again on the next visit of the list. */
function endHighlight(event: AnimationEvent): void {
    if (event.animationName === 'highlight') {
        clearHighlight();
    }
}

/** The bin asks first: a dialog confirms before the entry is deleted. */
const isConfirmingDelete = ref(false);
const isDeleting = ref(false);

function deleteEntry(): void {
    isDeleting.value = true;
    emit('delete', () => {
        isDeleting.value = false;
        isConfirmingDelete.value = false;
    });
}
</script>

<template>
    <article
        class="scroll-my-28 border shadow-[0_1px_3px_rgb(0_0_0/0.1),0_1px_2px_rgb(0_0_0/0.06)] lg:flex lg:h-full lg:scroll-mt-88 lg:flex-col lg:transition-colors lg:duration-200 lg:hover:border-hairline"
        ref="card"
        :class="[tint, { 'animate-highlight': highlighted }]"
        @animationend.self="endHighlight"
        :data-entry-kind="kind"
        :data-entry-id="entry.id"
    >
        <div class="flex items-start lg:flex-1">
            <slot name="lead" />

            <button
                type="button"
                class="group/edit min-w-0 flex-1 py-3 text-left lg:cursor-pointer"
                :class="slots.lead ? 'pl-0' : 'pl-4'"
                :aria-label="t('Edit “:title”', { title: entry.title })"
                @click="emit('edit')"
            >
                <h3
                    class="font-title text-base leading-snug break-words decoration-muted-foreground decoration-1 underline-offset-4 lg:group-hover/edit:underline"
                    :class="{
                        'text-muted-foreground line-through': completed,
                    }"
                >
                    {{ entry.title }}
                </h3>
                <p
                    class="mt-1 line-clamp-2 text-sm break-words text-muted-foreground"
                >
                    {{ entry.content }}
                </p>
            </button>

            <button
                type="button"
                class="flex size-11 shrink-0 items-center justify-center text-lg transition-colors duration-200 lg:cursor-pointer"
                :class="
                    entry.is_important
                        ? ''
                        : 'text-border hover:text-muted-foreground'
                "
                :aria-pressed="entry.is_important"
                :aria-label="
                    entry.is_important
                        ? t('Remove the important mark from “:title”', {
                              title: entry.title,
                          })
                        : t('Mark “:title” as important', {
                              title: entry.title,
                          })
                "
                @click="emit('toggleImportant')"
            >
                <!-- A finished task keeps its mark but no longer asks for attention. -->
                <ImportantDot
                    :active="entry.is_important"
                    :pulsing="!completed"
                />
            </button>
        </div>

        <footer
            class="flex min-h-11 flex-wrap items-center gap-x-3 gap-y-1 border-t border-border py-1 pr-1 pl-4"
        >
            <slot name="meta" />

            <div class="ml-auto flex items-center">
                <slot name="tools" />

                <template v-if="!actionsHidden">
                    <slot name="actions" />
                    <button
                        type="button"
                        class="flex size-11 items-center justify-center text-muted-foreground transition-colors duration-200 hover:text-foreground lg:cursor-pointer"
                        :aria-label="
                            t('Delete “:title”', { title: entry.title })
                        "
                        @click="isConfirmingDelete = true"
                    >
                        <Trash2 class="size-4" aria-hidden="true" />
                    </button>
                </template>
            </div>
        </footer>

        <ConfirmDelete
            v-model:open="isConfirmingDelete"
            :title="entry.title"
            :deleting="isDeleting"
            :kind="kind"
            @confirm="deleteEntry"
        />
    </article>
</template>
