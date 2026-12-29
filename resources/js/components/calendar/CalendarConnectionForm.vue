<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import ThinkingOrb from '@/components/ThinkingOrb.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/composables/useTranslation';
import { formatMoment } from '@/lib/dates';
import {
    destroy,
    disconnect,
    redirect,
    test,
    update,
} from '@/routes/calendar-connections';
import type { CalendarConnection, CalendarCredentialField } from '@/types';

interface Props {
    connection: CalendarConnection;
    title: string;
    /** Where the user gets the credentials from. */
    hint: string;
    fields: CalendarCredentialField[];
}

const props = defineProps<Props>();

/**
 * One calendar service in the profile: its credentials, then the connection.
 * Saved credentials are never shown again, only that they are saved.
 */
const { t } = useTranslation();
const { copy, copied } = useClipboard();

const form = useForm<Record<string, string>>(
    Object.fromEntries(props.fields.map((field) => [field.name, ''])),
);

const provider = computed(() => props.connection.provider);
const usesOAuth = computed(() => props.connection.redirect_uri !== null);

const status = computed(() => {
    if (props.connection.is_connected && props.connection.connected_at) {
        return t('Connected since :date', {
            date: formatMoment(props.connection.connected_at),
        });
    }

    return props.connection.has_credentials
        ? t('Credentials saved, not connected')
        : t('Not set up');
});

function fieldId(name: string): string {
    return `calendar-${provider.value}-${name}`;
}

function saveCredentials(): void {
    form.put(update.url(provider.value), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function removeCredentials(): void {
    router.delete(destroy.url(provider.value), { preserveScroll: true });
}

function testAndConnect(): void {
    router.post(test.url(provider.value), {}, { preserveScroll: true });
}

function disconnectCalendar(): void {
    router.delete(disconnect.url(provider.value), { preserveScroll: true });
}
</script>

<template>
    <article
        class="space-y-6 border-t border-hairline pt-8 first:border-t-0 first:pt-0"
        :aria-labelledby="fieldId('title')"
    >
        <header class="space-y-2">
            <h3 :id="fieldId('title')" class="band-type">{{ title }}</h3>
            <p class="readout flex items-center gap-2">
                <span
                    :class="
                        connection.is_connected
                            ? 'text-signal'
                            : 'text-hairline'
                    "
                    aria-hidden="true"
                    >✦</span
                >
                {{ status }}
            </p>
            <p v-if="connection.last_error_label" class="text-sm" role="alert">
                {{ connection.last_error_label }}
            </p>
        </header>

        <p class="text-sm text-muted-foreground">{{ hint }}</p>

        <!-- Shown in full, wrapped: it must be registered to the letter. -->
        <div v-if="connection.redirect_uri" class="grid gap-2">
            <p :id="fieldId('redirect-uri')" class="text-sm font-medium">
                {{ t('Redirect URI') }}
            </p>
            <div class="flex items-stretch gap-2">
                <code
                    class="readout flex min-h-11 flex-1 items-center border border-input px-3 py-2 break-all normal-case select-all"
                    :aria-labelledby="fieldId('redirect-uri')"
                    >{{ connection.redirect_uri }}</code
                >
                <Button
                    type="button"
                    variant="outline"
                    class="h-auto min-h-11 shrink-0 bg-transparent"
                    @click="copy(connection.redirect_uri)"
                >
                    <span aria-live="polite">{{
                        copied ? t('Copied') : t('Copy')
                    }}</span>
                </Button>
            </div>
        </div>

        <form class="space-y-6" @submit.prevent="saveCredentials">
            <div v-for="field in fields" :key="field.name" class="grid gap-2">
                <Label :for="fieldId(field.name)">{{ field.label }}</Label>
                <Input
                    :id="fieldId(field.name)"
                    v-model="form[field.name]"
                    :type="field.type"
                    class="mt-1 block w-full"
                    autocomplete="off"
                    spellcheck="false"
                    :maxlength="field.maxlength"
                    :placeholder="field.placeholder"
                    :required="!field.isOptional"
                    :aria-invalid="!!form.errors[field.name]"
                />
                <InputError :message="form.errors[field.name]" />
            </div>

            <div class="flex flex-wrap gap-2">
                <Button class="h-11" :disabled="form.processing">
                    <ThinkingOrb v-if="form.processing" state="working" />
                    {{
                        connection.has_credentials
                            ? t('Replace credentials')
                            : t('Save credentials')
                    }}
                </Button>
                <Button
                    v-if="connection.has_credentials"
                    type="button"
                    variant="outline"
                    class="h-11 bg-transparent"
                    @click="removeCredentials"
                >
                    {{ t('Remove credentials') }}
                </Button>
            </div>
        </form>

        <div v-if="connection.has_credentials" class="space-y-3">
            <div class="flex flex-wrap gap-2">
                <Button
                    v-if="connection.is_connected"
                    type="button"
                    variant="outline"
                    class="h-11 bg-transparent"
                    @click="disconnectCalendar"
                >
                    {{ t('Disconnect') }}
                </Button>
                <!-- A plain link: the consent page is on another site, so the browser leaves the app. -->
                <Button v-else-if="usesOAuth" class="h-11" as-child>
                    <a :href="redirect.url(provider)">
                        {{
                            connection.last_error
                                ? t('Reconnect')
                                : t('Connect')
                        }}
                    </a>
                </Button>
                <Button
                    v-if="!usesOAuth"
                    type="button"
                    :variant="connection.is_connected ? 'outline' : 'default'"
                    :class="[
                        'h-11',
                        connection.is_connected ? 'bg-transparent' : '',
                    ]"
                    @click="testAndConnect"
                >
                    {{
                        connection.is_connected
                            ? t('Test again')
                            : t('Test and connect')
                    }}
                </Button>
            </div>
            <p class="text-sm text-muted-foreground">
                {{
                    connection.is_connected
                        ? t(
                              'Disconnecting stops the sync and forgets which event belongs to which task. Events already in the calendar stay there.',
                          )
                        : t(
                              'Once connected, every task with a due date is written into the calendar.',
                          )
                }}
            </p>
        </div>
    </article>
</template>
