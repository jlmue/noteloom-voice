<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import ThinkingOrb from '@/components/ThinkingOrb.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/composables/useTranslation';
import { destroy, update } from '@/routes/claude-api-key';
import { update as updateDailyLimit } from '@/routes/daily-solution-limit';

/**
 * The user's own Claude API key. With it Claude writes the title and text of
 * a spoken note and works out due dates. The saved key is never shown again.
 */
const { t } = useTranslation();
const page = usePage();
const hasKey = computed(() => page.props.auth.user.has_claude_api_key);

const form = useForm({ api_key: '' });

function saveKey(): void {
    form.put(update.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

const limitForm = useForm({
    daily_solution_limit: page.props.auth.user.daily_solution_limit,
});

function saveDailyLimit(): void {
    limitForm.put(updateDailyLimit.url(), { preserveScroll: true });
}

function removeKey(): void {
    router.delete(destroy.url(), { preserveScroll: true });
}
</script>

<template>
    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            :title="t('Claude API key')"
            :description="
                t(
                    'With your own key from the Claude Console, Claude writes the title and text of your spoken notes and understands due dates. Without one, notes are saved as you spoke them.',
                )
            "
        />

        <div class="space-y-6">
            <p class="readout flex items-center gap-2">
                <span
                    :class="hasKey ? 'text-signal' : 'text-hairline'"
                    aria-hidden="true"
                    >✦</span
                >
                {{ hasKey ? t('A key is saved') : t('No key saved') }}
            </p>

            <form class="space-y-6" @submit.prevent="saveKey">
                <div class="grid gap-2">
                    <Label for="claude-api-key">{{
                        hasKey ? t('Replace the key') : t('API key')
                    }}</Label>
                    <Input
                        id="claude-api-key"
                        v-model="form.api_key"
                        type="password"
                        class="mt-1 block w-full"
                        autocomplete="off"
                        spellcheck="false"
                        maxlength="255"
                        placeholder="sk-ant-…"
                        required
                        :aria-invalid="!!form.errors.api_key"
                    />
                    <InputError :message="form.errors.api_key" />
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button class="h-11" :disabled="form.processing">
                        <ThinkingOrb v-if="form.processing" state="working" />
                        {{ t('Save key') }}
                    </Button>
                    <Button
                        v-if="hasKey"
                        type="button"
                        variant="outline"
                        class="h-11 bg-transparent"
                        @click="removeKey"
                    >
                        {{ t('Remove key') }}
                    </Button>
                </div>
            </form>

            <form class="space-y-6" @submit.prevent="saveDailyLimit">
                <div class="grid gap-2">
                    <Label for="daily-solution-limit">{{
                        t('Automatic searches per day')
                    }}</Label>
                    <p class="text-sm text-muted-foreground">
                        {{
                            t(
                                'Once a day Claude searches the web for a solution to each note and open task that has none. Every search is billed to your key. This is the most it may start per day; 0 turns it off.',
                            )
                        }}
                    </p>
                    <Input
                        id="daily-solution-limit"
                        v-model.number="limitForm.daily_solution_limit"
                        type="number"
                        inputmode="numeric"
                        class="mt-1 block w-28"
                        min="0"
                        max="50"
                        step="1"
                        required
                        :aria-invalid="!!limitForm.errors.daily_solution_limit"
                    />
                    <InputError
                        :message="limitForm.errors.daily_solution_limit"
                    />
                </div>

                <Button class="h-11" :disabled="limitForm.processing">
                    <ThinkingOrb v-if="limitForm.processing" state="working" />
                    {{ t('Save limit') }}
                </Button>
            </form>
        </div>
    </div>
</template>
