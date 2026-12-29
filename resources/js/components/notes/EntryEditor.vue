<script setup lang="ts">
import { useMediaQuery } from '@vueuse/core';
import {
    ArrowBigUp,
    ArrowRightLeft,
    Command,
    CornerDownLeft,
    Delete,
} from '@lucide/vue';
import { computed, onMounted, ref, useTemplateRef, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ConfirmDelete from '@/components/notes/ConfirmDelete.vue';
import EntrySolutions from '@/components/notes/EntrySolutions.vue';
import ImportantDot from '@/components/notes/ImportantDot.vue';
import ThinkingOrb from '@/components/ThinkingOrb.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useTranslation } from '@/composables/useTranslation';
import { formatMoment } from '@/lib/dates';
import type { EntryKind } from '@/types';

/**
 * The editor a note and a task share; NoteEditor and TaskEditor say what saving, deleting and converting do.
 */
interface Props {
    kind: EntryKind;
    /** The ID of the entry being edited, or null while a new one is written. */
    entryId: number | null;
    heading: string;
    /** The validation messages of the form, by field. */
    /** The title as it is saved, which the delete dialog names; missing for a new entry. */
    savedTitle?: string;
    errors: Partial<Record<'title' | 'content' | 'is_important', string>>;
    /** True while the form is being saved. */
    processing: boolean;
    /** The quiet action that makes the entry the other kind, such as "Make it a task". */
    convertLabel: string;
    /** False while the form has changes that converting would throw away. */
    canConvert: boolean;
    /** True while an existing entry has changes that are not saved. */
    hasChanges?: boolean;
    /** When the entry was written, as an ISO moment; shown in the head on large screens. */
    createdAt?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
    hasChanges: false,
    createdAt: null,
});

const emit = defineEmits<{
    save: [];
    /** Delete the entry; call `done` once it is gone. */
    delete: [done: () => void];
    /** Make the entry the other kind; call `done` once that has happened. */
    convert: [done: () => void];
    /** The user is typing in a field, so its validation message is out of date. */
    clearError: [field: 'title' | 'content'];
}>();

const isOpen = defineModel<boolean>('open', { required: true });
const title = defineModel<string>('title', { required: true });
const content = defineModel<string>('content', { required: true });
const isImportant = defineModel<boolean>('important', { required: true });

const { t } = useTranslation();

/**
 * A sheet from the bottom on phones; from `lg` a panel on the right with the solutions in a second column.
 */
const isLargeScreen = useMediaQuery('(min-width: 1024px)');
const panelClass = computed(() => {
    if (!isLargeScreen.value) {
        return 'mx-auto max-h-[92svh] max-w-2xl overflow-y-auto';
    }

    return props.entryId !== null
        ? 'w-[min(72rem,94vw)] overflow-hidden sm:max-w-none'
        : 'w-[30rem] overflow-hidden sm:max-w-none';
});

/** Command and Enter saves on a Mac, Control and Enter elsewhere; known once in the browser. */
const shortcutKey = ref<'command' | 'control' | null>(null);

onMounted(() => {
    shortcutKey.value = /Mac|iPhone|iPad/.test(navigator.userAgent)
        ? 'command'
        : 'control';
});

const contentField = useTemplateRef<HTMLTextAreaElement>('contentField');

// A title is one line: a pasted line break becomes a space.
watch(title, (value) => {
    if (value.includes('\n')) {
        title.value = value.replace(/\s*\n\s*/g, ' ');
    }
});

/**
 * A new entry starts in the title; an existing one puts the cursor at the end of its text.
 */
function placeCursor(event: Event): void {
    if (props.entryId === null || contentField.value === null) {
        return;
    }

    event.preventDefault();
    contentField.value.focus();
    contentField.value.setSelectionRange(
        content.value.length,
        content.value.length,
    );
}

const isConfirmingDelete = ref(false);

/** Opens the "Really delete?" dialog; only an entry that exists can be deleted. */
function askToDelete(): void {
    if (props.entryId !== null) {
        isConfirmingDelete.value = true;
    }
}
const isDeleting = ref(false);
const isConverting = ref(false);

watch(isOpen, (opened) => {
    if (opened) {
        isConfirmingDelete.value = false;
    }
});

function deleteEntry(): void {
    isDeleting.value = true;
    emit('delete', () => {
        isDeleting.value = false;
        isConfirmingDelete.value = false;
        isOpen.value = false;
    });
}

function convertEntry(): void {
    isConverting.value = true;
    emit('convert', () => {
        isConverting.value = false;
        isOpen.value = false;
    });
}
</script>

<template>
    <Sheet v-model:open="isOpen">
        <SheetContent
            :side="isLargeScreen ? 'right' : 'bottom'"
            class="gap-0 border-hairline bg-background p-0"
            :class="panelClass"
            @open-auto-focus="placeCursor"
        >
            <!-- Large screens: the heading steps back to a small label, because the
                 title of the entry itself is the large line of the page. -->
            <SheetHeader
                class="border-b border-border px-5 py-4 text-left lg:flex-row lg:items-center lg:justify-between lg:gap-4 lg:space-y-0 lg:py-0 lg:pr-16 lg:pl-8"
            >
                <SheetTitle
                    class="font-display text-2xl font-normal lg:flex lg:h-14 lg:items-center lg:font-title lg:text-xs lg:tracking-[0.16em] lg:uppercase"
                >
                    {{ heading }}
                </SheetTitle>
                <SheetDescription class="sr-only">
                    {{
                        kind === 'task'
                            ? t('Title, text, importance and due date.')
                            : t('Title, text and importance.')
                    }}
                </SheetDescription>
                <p
                    v-if="entryId !== null"
                    class="readout hidden items-center gap-2 text-muted-foreground lg:flex"
                    aria-live="polite"
                >
                    <template v-if="hasChanges">
                        <span
                            class="size-1.5 rounded-full bg-attention"
                            aria-hidden="true"
                        ></span>
                        {{ t('Unsaved changes') }}
                    </template>
                    <template v-else-if="createdAt">
                        {{
                            t('Created :date', {
                                date: formatMoment(createdAt),
                            })
                        }}
                    </template>
                </p>
            </SheetHeader>

            <!-- Command (or Control), Shift and Backspace asks to delete, from anywhere
                 in the editor. Without Shift the keys belong to the text field. -->
            <div
                class="contents lg:flex lg:min-h-0 lg:flex-1"
                @keydown.meta.shift.backspace.prevent="askToDelete"
                @keydown.ctrl.shift.backspace.prevent="askToDelete"
            >
                <!-- Phones: a plain form in the sheet. Large screens: a page to write on,
                     title and text without frames, and the actions fixed at its foot. -->
                <form
                    class="flex flex-col gap-5 px-5 py-5 lg:min-h-0 lg:w-[30rem] lg:shrink-0 lg:gap-0 lg:p-0"
                    novalidate
                    @submit.prevent="emit('save')"
                    @keydown.meta.enter.prevent="emit('save')"
                    @keydown.ctrl.enter.prevent="emit('save')"
                >
                    <div
                        class="contents lg:flex lg:min-h-0 lg:flex-1 lg:flex-col lg:overflow-y-auto lg:px-8 lg:pt-8 lg:pb-6"
                    >
                        <div class="grid gap-2">
                            <Label
                                for="note-title"
                                class="band-type lg:sr-only"
                                >{{ t('Title') }}</Label
                            >
                            <!-- A text area of one line that grows with a long title; Enter
                                 goes on to the text instead of breaking the line. -->
                            <textarea
                                id="note-title"
                                v-model="title"
                                rows="1"
                                class="[field-sizing:content] min-h-12 w-full resize-none border border-input bg-card px-3 py-2.5 text-base outline-none placeholder:text-muted-foreground focus-visible:border-ring aria-invalid:border-destructive lg:min-h-0 lg:border-0 lg:border-b lg:border-border lg:bg-transparent lg:px-0 lg:pt-0 lg:pb-4 lg:font-display lg:text-[1.75rem] lg:leading-tight lg:focus-visible:border-foreground"
                                maxlength="120"
                                required
                                autocomplete="off"
                                :placeholder="t('Title')"
                                :aria-invalid="!!errors.title"
                                @keydown.enter.exact.prevent="
                                    contentField?.focus()
                                "
                                @input="emit('clearError', 'title')"
                            ></textarea>
                            <InputError :message="errors.title" />
                        </div>

                        <div
                            class="grid gap-2 lg:mt-5 lg:flex lg:min-h-0 lg:flex-1 lg:flex-col"
                        >
                            <Label
                                for="note-content"
                                class="band-type lg:sr-only"
                                >{{ t('Text') }}</Label
                            >
                            <textarea
                                id="note-content"
                                ref="contentField"
                                v-model="content"
                                class="min-h-36 w-full border border-input bg-card px-3 py-2 text-base outline-none placeholder:text-muted-foreground focus-visible:border-ring aria-invalid:border-destructive lg:min-h-48 lg:flex-1 lg:resize-none lg:border-0 lg:bg-transparent lg:p-0 lg:leading-7"
                                maxlength="5000"
                                required
                                :placeholder="t('Write it down …')"
                                :aria-invalid="!!errors.content"
                                @input="emit('clearError', 'content')"
                            ></textarea>
                            <!-- Large screens: above the text, where the eye is, not under a tall empty area. -->
                            <div
                                class="flex items-start justify-between gap-3 lg:order-first"
                            >
                                <InputError :message="errors.content" />
                                <!-- Only near the limit: the count is noise before that. -->
                                <span
                                    v-if="content.length > 4500"
                                    class="readout ml-auto text-muted-foreground"
                                >
                                    {{ content.length }} / 5000
                                </span>
                            </div>
                        </div>
                    </div>

                    <div
                        class="contents lg:grid lg:shrink-0 lg:grid-cols-2 lg:gap-3 lg:border-t lg:border-border lg:px-8 lg:py-6"
                    >
                        <label
                            class="band-type flex h-12 cursor-pointer items-center justify-center gap-2.5 border transition-colors duration-200 has-focus-visible:outline-2 has-focus-visible:outline-offset-2"
                            :class="[
                                isImportant
                                    ? 'border-foreground bg-card text-foreground'
                                    : 'border-input bg-card text-muted-foreground lg:hover:border-hairline lg:hover:text-foreground',
                                { 'lg:col-span-2': entryId === null },
                            ]"
                        >
                            <input
                                v-model="isImportant"
                                type="checkbox"
                                class="sr-only"
                            />
                            <ImportantDot :active="isImportant" />
                            {{ t('Important') }}
                        </label>
                        <InputError
                            class="lg:order-2 lg:col-span-2"
                            :message="errors.is_important"
                        />

                        <!-- What only one kind has, such as the due date of a task. -->
                        <div class="empty:hidden lg:order-3 lg:col-span-2">
                            <slot name="fields" />
                        </div>

                        <div
                            class="flex items-center gap-3 pt-1 lg:order-4 lg:col-span-2 lg:pt-2"
                        >
                            <Button
                                type="submit"
                                class="band-type h-12 flex-1 gap-3"
                                :disabled="processing"
                            >
                                <ThinkingOrb
                                    v-if="processing"
                                    state="working"
                                />
                                {{ processing ? t('Saving') : t('Save') }}
                                <!-- The shortcut as two drawn keys: glyphs from a text font sit
                                     at different heights and sizes on each system. -->
                                <span
                                    v-if="!processing && shortcutKey"
                                    class="hidden items-center gap-1 opacity-60 lg:flex"
                                    aria-hidden="true"
                                >
                                    <Command
                                        v-if="shortcutKey === 'command'"
                                        class="size-3.5"
                                    />
                                    <span v-else class="readout">Ctrl</span>
                                    <CornerDownLeft class="size-3.5" />
                                </span>
                            </Button>

                            <template v-if="entryId !== null">
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="band-type h-12 gap-3 border-input bg-transparent px-5"
                                    @click="askToDelete"
                                >
                                    {{ t('Delete') }}
                                    <span
                                        v-if="shortcutKey"
                                        class="hidden items-center gap-1 opacity-60 lg:flex"
                                        aria-hidden="true"
                                    >
                                        <Command
                                            v-if="shortcutKey === 'command'"
                                            class="size-3.5"
                                        />
                                        <span v-else class="readout">Ctrl</span>
                                        <ArrowBigUp class="size-3.5" />
                                        <Delete class="size-3.5" />
                                    </span>
                                </Button>
                            </template>
                        </div>

                        <!-- A note becomes a task and a task a note. It converts what is saved,
                             so it waits while the form has changes that are not. On a large
                             screen it sits beside the important mark. -->
                        <button
                            v-if="entryId !== null"
                            type="button"
                            class="band-type flex min-h-12 items-center justify-center gap-2 border border-dashed border-input text-muted-foreground transition-colors duration-200 hover:border-hairline hover:text-foreground disabled:pointer-events-none disabled:opacity-50 lg:order-1 lg:cursor-pointer"
                            :disabled="
                                !canConvert || isConverting || processing
                            "
                            :aria-label="convertLabel"
                            :title="
                                canConvert
                                    ? convertLabel
                                    : t('Save your changes first.')
                            "
                            @click="convertEntry"
                        >
                            <ThinkingOrb v-if="isConverting" state="working" />
                            <ArrowRightLeft
                                v-else
                                class="size-4"
                                aria-hidden="true"
                            />
                            <!-- The arrows say "convert", the word says into what. -->
                            {{ kind === 'note' ? t('Task') : t('Note') }}
                        </button>
                    </div>
                </form>

                <EntrySolutions
                    v-if="entryId !== null && isOpen"
                    :kind="kind"
                    :entry-id="entryId"
                    class="lg:min-w-0 lg:flex-1 lg:overflow-y-auto lg:border-t-0 lg:border-l"
                />
            </div>
        </SheetContent>
    </Sheet>

    <ConfirmDelete
        v-model:open="isConfirmingDelete"
        :title="savedTitle ?? title"
        :deleting="isDeleting"
        :kind="kind"
        @confirm="deleteEntry"
    />
</template>
