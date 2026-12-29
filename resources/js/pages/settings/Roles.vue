<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { useTranslation } from '@/composables/useTranslation';
import { index } from '@/routes/roles';
import type { RoleSummary } from '@/types';

/**
 * The roles, what each one may do and how many users hold it.
 */
interface Props {
    roles: RoleSummary[];
}

defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Roles', href: index() }],
    },
});

const { t } = useTranslation();
</script>

<template>
    <Head :title="t('Roles')" />

    <h1 class="sr-only">{{ t('Roles') }}</h1>

    <!-- Two children, like every settings section: on wide screens the layout
         puts the heading on the left and everything else on the right. -->
    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            :title="t('Roles')"
            :description="
                t(
                    'What each role may do. Every user works with their own notes and tasks.',
                )
            "
        />

        <ul class="flex flex-col border-t border-border">
            <li
                v-for="role in roles"
                :key="role.name"
                class="flex flex-col gap-3 border-b border-border py-5"
            >
                <div class="flex items-baseline justify-between gap-4">
                    <h2 class="font-title text-lg">{{ role.name_label }}</h2>
                    <span class="readout shrink-0 text-muted-foreground">
                        {{
                            role.users_count === 1
                                ? t('1 user')
                                : t(':count users', {
                                      count: role.users_count,
                                  })
                        }}
                    </span>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{ role.description }}
                </p>

                <ul
                    v-if="role.permissions.length > 0"
                    class="flex flex-col gap-1.5"
                    :aria-label="
                        t('Permissions of :role', { role: role.name_label })
                    "
                >
                    <li
                        v-for="permission in role.permissions"
                        :key="permission.name"
                        class="flex items-center gap-2 text-sm"
                    >
                        <Check
                            class="size-3.5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        {{ permission.name_label }}
                    </li>
                </ul>
                <p v-else class="readout text-muted-foreground">
                    {{ t('No extra permissions') }}
                </p>
            </li>
        </ul>
    </div>
</template>
