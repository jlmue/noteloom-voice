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
import { formatMoment } from '@/lib/dates';
import { destroy, update } from '@/routes/gitlab-connection';
import type { GitlabConnection } from '@/types';

/**
 * GitLab sync in the profile; a saved token is never shown again, only that one is saved.
 */
const { t } = useTranslation();
const page = usePage();

const connection = computed(
    () => page.props.gitlabConnection as GitlabConnection | null,
);
const hasToken = computed(() => connection.value?.has_token ?? false);

const form = useForm({
    base_url: connection.value?.base_url ?? '',
    project: connection.value?.project ?? '',
    token: '',
    is_enabled: connection.value?.is_enabled ?? false,
});

// Bound, not written into the template: vue-tsc reads "//" in a plain attribute as a comment.
const addressExample = 'https://gitlab.example.com';

const status = computed(() => {
    if (!connection.value) {
        return t('Not set up');
    }

    return connection.value.is_enabled ? t('Sync is on') : t('Sync is off');
});

const lastSync = computed(() =>
    connection.value?.last_synced_at
        ? t('Last synced :date', {
              date: formatMoment(connection.value.last_synced_at),
          })
        : null,
);

function saveConnection(): void {
    form.put(update.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset('token'),
    });
}

function removeConnection(): void {
    router.delete(destroy.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.defaults({
                base_url: '',
                project: '',
                token: '',
                is_enabled: false,
            });
            form.reset();
            form.clearErrors();
        },
    });
}
</script>

<template>
    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            :title="t('GitLab sync')"
            :description="
                t(
                    'Every task becomes an issue in your GitLab project, one task a minute. The solution by Claude and the chat that follows are added as comments. Changes go one way: from here into GitLab. The access token is stored encrypted and never shown again.',
                )
            "
        />

        <div class="space-y-6">
            <div class="space-y-2">
                <p class="readout flex items-center gap-2">
                    <span
                        :class="
                            connection?.is_enabled
                                ? 'text-signal'
                                : 'text-hairline'
                        "
                        aria-hidden="true"
                        >✦</span
                    >
                    {{ status }}
                    <template v-if="lastSync"> · {{ lastSync }}</template>
                </p>
                <p
                    v-if="connection?.last_error_label"
                    class="text-sm"
                    role="alert"
                >
                    {{ connection.last_error_label }}
                </p>
            </div>

            <form class="space-y-6" @submit.prevent="saveConnection">
                <div class="grid gap-2">
                    <Label for="gitlab-base-url">{{
                        t('GitLab address')
                    }}</Label>
                    <Input
                        id="gitlab-base-url"
                        v-model="form.base_url"
                        type="url"
                        class="mt-1 block w-full"
                        autocomplete="off"
                        spellcheck="false"
                        maxlength="255"
                        :placeholder="addressExample"
                        required
                        :aria-invalid="!!form.errors.base_url"
                    />
                    <InputError :message="form.errors.base_url" />
                </div>

                <div class="grid gap-2">
                    <Label for="gitlab-project">{{ t('Project') }}</Label>
                    <Input
                        id="gitlab-project"
                        v-model="form.project"
                        type="text"
                        class="mt-1 block w-full"
                        autocomplete="off"
                        spellcheck="false"
                        maxlength="255"
                        placeholder="group/project"
                        required
                        aria-describedby="gitlab-project-hint"
                        :aria-invalid="!!form.errors.project"
                    />
                    <p
                        id="gitlab-project-hint"
                        class="text-sm text-muted-foreground"
                    >
                        {{
                            t(
                                'The project ID or the full path of the project, as in its address.',
                            )
                        }}
                    </p>
                    <InputError :message="form.errors.project" />
                </div>

                <div class="grid gap-2">
                    <Label for="gitlab-token">{{
                        hasToken
                            ? t('Replace the access token')
                            : t('Access token')
                    }}</Label>
                    <Input
                        id="gitlab-token"
                        v-model="form.token"
                        type="password"
                        class="mt-1 block w-full"
                        autocomplete="off"
                        spellcheck="false"
                        maxlength="255"
                        :placeholder="
                            hasToken ? t('A token is saved') : 'glpat-…'
                        "
                        :required="!hasToken"
                        aria-describedby="gitlab-token-hint"
                        :aria-invalid="!!form.errors.token"
                    />
                    <p
                        id="gitlab-token-hint"
                        class="text-sm text-muted-foreground"
                    >
                        {{
                            hasToken
                                ? t(
                                      'Leave this empty to keep the saved token. A new address needs the token again.',
                                  )
                                : t(
                                      'A personal or project access token with the scope “api”.',
                                  )
                        }}
                    </p>
                    <InputError :message="form.errors.token" />
                </div>

                <div class="grid gap-2">
                    <label
                        class="band-type flex min-h-12 cursor-pointer items-center justify-between gap-3 border bg-card px-4 py-2 transition-colors duration-200 has-focus-visible:outline-2 has-focus-visible:outline-offset-2"
                        :class="
                            form.is_enabled
                                ? 'border-foreground text-foreground'
                                : 'border-input text-muted-foreground lg:hover:border-hairline lg:hover:text-foreground'
                        "
                    >
                        <input
                            v-model="form.is_enabled"
                            type="checkbox"
                            role="switch"
                            class="sr-only"
                        />
                        <span class="flex items-center gap-2.5">
                            <span
                                :class="
                                    form.is_enabled
                                        ? 'text-signal'
                                        : 'text-hairline'
                                "
                                aria-hidden="true"
                                >✦</span
                            >
                            {{ t('Sync tasks to GitLab') }}
                        </span>
                        <span aria-hidden="true">{{
                            form.is_enabled ? t('On') : t('Off')
                        }}</span>
                    </label>
                    <InputError :message="form.errors.is_enabled" />
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button class="h-11" :disabled="form.processing">
                        <ThinkingOrb v-if="form.processing" state="working" />
                        {{ t('Save') }}
                    </Button>
                    <Button
                        v-if="connection"
                        type="button"
                        variant="outline"
                        class="h-11 bg-transparent"
                        @click="removeConnection"
                    >
                        {{ t('Remove connection') }}
                    </Button>
                </div>
            </form>
        </div>
    </div>
</template>
