<script setup lang="ts">
import { useTemplateRef } from 'vue';
import ThinkingOrb from '@/components/ThinkingOrb.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useTranslation } from '@/composables/useTranslation';
import type { EntryKind } from '@/types';

/**
 * Asks before deleting; "Delete" has the focus, so Enter deletes and Escape keeps.
 */
defineProps<{
    /** The title of the note or task, named in the question. */
    title: string;
    /** True while the entry is being deleted. */
    deleting?: boolean;
    /** A note waits in the archive for a month; a task stays there. */
    kind: EntryKind;
}>();

defineEmits<{ confirm: [] }>();

const isOpen = defineModel<boolean>('open', { required: true });

const { t } = useTranslation();

const deleteButton = useTemplateRef<HTMLElement>('deleteButton');

/** The dialog would focus its first button, "Cancel"; Enter is meant to delete. */
function focusDelete(event: Event): void {
    event.preventDefault();
    deleteButton.value?.focus();
}
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent
            class="gap-6 rounded-none border-hairline p-6 sm:max-w-md lg:p-8"
            :show-close-button="false"
            @open-auto-focus="focusDelete"
        >
            <DialogHeader class="gap-3 text-left">
                <DialogTitle class="font-display text-2xl font-normal">
                    {{ t('Really delete?') }}
                </DialogTitle>
                <DialogDescription class="text-sm break-words">
                    {{
                        kind === 'task'
                            ? t(
                                  '“:title” leaves your lists and moves to the archive.',
                                  { title },
                              )
                            : t(
                                  '“:title” moves to the archive and is deleted for good after one month.',
                                  { title },
                              )
                    }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid grid-cols-2 gap-3">
                <Button
                    type="button"
                    variant="outline"
                    class="band-type h-12 border-input bg-transparent"
                    @click="isOpen = false"
                >
                    {{ t('Cancel') }}
                </Button>
                <!-- A plain button, so the dialog can hand it the focus. -->
                <button
                    ref="deleteButton"
                    type="button"
                    class="band-type flex h-12 items-center justify-center gap-2 bg-destructive text-sm text-white transition-colors duration-200 hover:bg-destructive/85 focus-visible:outline-1 focus-visible:outline-offset-[3px] focus-visible:outline-foreground/70 disabled:pointer-events-none disabled:opacity-50 lg:cursor-pointer"
                    :disabled="deleting"
                    @click="$emit('confirm')"
                >
                    <ThinkingOrb v-if="deleting" state="working" />
                    {{ t('Delete') }}
                </button>
            </div>
        </DialogContent>
    </Dialog>
</template>
