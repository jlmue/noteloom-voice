<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import CalendarConnectionForm from '@/components/calendar/CalendarConnectionForm.vue';
import Heading from '@/components/Heading.vue';
import { useTranslation } from '@/composables/useTranslation';
import type {
    CalendarConnection,
    CalendarCredentialField,
    CalendarProvider,
} from '@/types';

interface ProviderSetup {
    title: string;
    hint: string;
    fields: CalendarCredentialField[];
}

/**
 * Calendar sync in the profile: Google and Microsoft through the user's own OAuth app, Synology through CalDAV.
 */
const { t } = useTranslation();
const page = usePage();

const connections = computed(
    () => page.props.calendarConnections as CalendarConnection[],
);

const clientSecret: CalendarCredentialField = {
    name: 'client_secret',
    label: t('Client secret'),
    type: 'password',
    maxlength: 255,
};

const setups: Record<CalendarProvider, ProviderSetup> = {
    google: {
        title: t('Google Calendar'),
        hint: t(
            'In the Google Cloud console, enable the Google Calendar API and create an OAuth client of the type “Web application”. Add the redirect URI below to it. Google only accepts redirect URIs with HTTPS on a public domain.',
        ),
        fields: [
            {
                name: 'client_id',
                label: t('Client ID'),
                type: 'text',
                placeholder: '….apps.googleusercontent.com',
                maxlength: 255,
            },
            clientSecret,
        ],
    },
    outlook: {
        title: t('Outlook calendar'),
        hint: t(
            'In the Microsoft Entra admin center, register an app, add the redirect URI below under the platform “Web” and create a client secret. Leave the tenant empty unless your organisation has its own.',
        ),
        fields: [
            {
                name: 'client_id',
                label: t('Application (client) ID'),
                type: 'text',
                placeholder: '00000000-0000-0000-0000-000000000000',
                maxlength: 36,
            },
            clientSecret,
            {
                name: 'tenant',
                label: t('Tenant (optional)'),
                type: 'text',
                placeholder: 'common',
                maxlength: 64,
                isOptional: true,
            },
        ],
    },
    synology: {
        title: t('Synology Calendar'),
        hint: t(
            'In Synology Calendar, point at the calendar, open the arrow next to its name and choose “CalDAV Account”. Copy the address given there for Thunderbird: it belongs to this one calendar. QuickConnect addresses do not work.',
        ),
        fields: [
            {
                name: 'server_url',
                label: t('CalDAV address'),
                type: 'url',
                placeholder: 'https://nas.example.com:5001/caldav/…',
                maxlength: 500,
            },
            {
                name: 'username',
                label: t('Username'),
                type: 'text',
                maxlength: 255,
            },
            {
                name: 'password',
                label: t('Password'),
                type: 'password',
                maxlength: 255,
            },
        ],
    },
};
</script>

<template>
    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            :title="t('Calendar sync')"
            :description="
                t(
                    'Tasks with a due date appear as all-day events in the calendars you connect here. Changes go one way: from here into the calendar. The credentials are stored encrypted and never shown again.',
                )
            "
        />

        <div class="space-y-8">
            <CalendarConnectionForm
                v-for="connection in connections"
                :key="connection.provider"
                :connection="connection"
                v-bind="setups[connection.provider]"
            />
        </div>
    </div>
</template>
