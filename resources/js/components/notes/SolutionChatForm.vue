<script setup lang="ts">
import { ArrowUp } from '@lucide/vue';
import { ref } from 'vue';
import { useTranslation } from '@/composables/useTranslation';

/**
 * The field to go on chatting with Claude under a solution. Enter sends,
 * Shift+Enter starts a new line.
 */
interface Props {
    /** True while Claude is still writing, so a second question has to wait. */
    disabled: boolean;
    /** Sends the question; resolves to true when the server accepted it. */
    send: (question: string) => Promise<boolean>;
}

const props = defineProps<Props>();

const { t } = useTranslation();
const question = ref('');

async function submit(): Promise<void> {
    const text = question.value.trim();

    if (text.length < 2 || props.disabled) {
        return;
    }

    if (await props.send(text)) {
        question.value = '';
    }
}
</script>

<template>
    <form class="flex items-end gap-2" @submit.prevent="submit">
        <label class="sr-only" for="solution-question">{{
            t('Ask Claude a follow-up question')
        }}</label>
        <textarea
            id="solution-question"
            v-model="question"
            rows="1"
            maxlength="1000"
            class="field-sizing-content max-h-40 min-h-11 flex-1 resize-none border border-input bg-card px-3 py-2.5 text-sm"
            :placeholder="t('Ask Claude a follow-up question')"
            @keydown.enter.exact.prevent="submit"
        />
        <button
            type="submit"
            class="flex size-11 shrink-0 items-center justify-center bg-primary text-primary-foreground transition-opacity duration-200 disabled:opacity-40 lg:cursor-pointer"
            :disabled="disabled || question.trim().length < 2"
            :aria-label="t('Send')"
        >
            <ArrowUp class="size-4" aria-hidden="true" />
        </button>
    </form>
</template>
