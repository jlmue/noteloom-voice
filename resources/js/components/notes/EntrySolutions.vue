<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import ClaudeAnswer from '@/components/notes/ClaudeAnswer.vue';
import SolutionChatForm from '@/components/notes/SolutionChatForm.vue';
import { Button } from '@/components/ui/button';
import { isWaitingForClaude, useSolutions } from '@/composables/useSolutions';
import { useTranslation } from '@/composables/useTranslation';
import { edit as editProfile } from '@/routes/profile';
import type { EntryKind } from '@/types';

/**
 * The solution Claude researched for one entry, and the chat that goes on below it.
 */
interface Props {
    kind: EntryKind;
    entryId: number;
}

const props = defineProps<Props>();

const { t } = useTranslation();
const page = usePage();
const {
    solutions,
    errorMessage,
    isStarting,
    loadSolutions,
    findSolution,
    askFollowUp,
    deleteSolution,
} = useSolutions();

const canUseClaude = computed(() => page.props.auth.user.has_claude_api_key);
const isSearching = computed(
    () => isStarting.value || solutions.value.some(isWaitingForClaude),
);

// A note and a task can share an ID, so both name the entry.
watch(
    () => [props.kind, props.entryId] as const,
    ([kind, id]) => loadSolutions(kind, id),
    { immediate: true },
);
</script>

<template>
    <section
        class="flex flex-col gap-4 border-t border-border px-5 py-5 lg:px-8 lg:pt-0 lg:pb-6"
    >
        <!-- In the side panel the heading stays in view while long answers scroll. -->
        <header
            class="flex items-center justify-between gap-3 lg:sticky lg:top-0 lg:z-10 lg:-mx-8 lg:border-b lg:border-border lg:bg-background lg:px-8 lg:py-4"
        >
            <h3 class="band-type">{{ t('Solutions') }}</h3>
            <Button
                v-if="canUseClaude && solutions.length === 0"
                type="button"
                variant="outline"
                class="band-type h-11 border-input bg-transparent px-4"
                :disabled="isSearching"
                @click="findSolution"
            >
                {{ t('Find a solution') }}
            </Button>
        </header>

        <p v-if="!canUseClaude" class="text-sm text-muted-foreground">
            {{
                t(
                    'Claude can search the web for a solution to this entry. It needs your Claude API key.',
                )
            }}
            <Link
                :href="editProfile()"
                class="text-foreground underline underline-offset-4"
                >{{ t('Add it in your profile') }}</Link
            >
        </p>

        <InputError :message="errorMessage" />

        <p
            v-if="canUseClaude && solutions.length === 0 && !isSearching"
            class="text-sm text-muted-foreground"
        >
            {{
                t(
                    'No solution yet. Claude searches the web and writes down what it finds.',
                )
            }}
        </p>

        <!-- A solution reads like a chat: Claude answers the entry above, and
             the user can go on asking below it. -->
        <ul class="flex flex-col gap-8" aria-live="polite">
            <li
                v-for="(solution, position) in solutions"
                :key="solution.id"
                class="flex flex-col gap-5"
            >
                <ClaudeAnswer
                    :status="solution.status"
                    :content="solution.content"
                    :sources="solution.sources"
                    :created-at="solution.created_at"
                >
                    <template #actions>
                        <button
                            v-if="solution.status !== 'searching'"
                            type="button"
                            class="-my-2 ml-auto flex size-11 items-center justify-center text-muted-foreground transition-colors duration-200 hover:text-foreground lg:cursor-pointer"
                            :aria-label="t('Delete this solution')"
                            @click="deleteSolution(solution)"
                        >
                            <Trash2 class="size-4" aria-hidden="true" />
                        </button>
                    </template>
                </ClaudeAnswer>

                <template
                    v-for="message in solution.messages"
                    :key="message.id"
                >
                    <!-- The user's own words stand in a field, set off to the right. -->
                    <p
                        v-if="message.role === 'user'"
                        class="ml-9 self-end border border-border bg-card px-3 py-2 text-sm break-words whitespace-pre-line"
                    >
                        <span class="sr-only">{{ t('You') }}: </span
                        >{{ message.content }}
                    </p>
                    <ClaudeAnswer
                        v-else
                        :status="message.status"
                        :content="message.content"
                        :sources="message.sources"
                        :created-at="message.created_at"
                    />
                </template>

                <!-- The chat goes on under the newest solution only. -->
                <SolutionChatForm
                    v-if="
                        canUseClaude &&
                        position === 0 &&
                        solution.status === 'found'
                    "
                    :disabled="isSearching"
                    :send="(question) => askFollowUp(solution, question)"
                />
            </li>
        </ul>
    </section>
</template>
