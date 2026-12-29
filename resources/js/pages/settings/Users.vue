<script setup lang="ts">
import { Head, InfiniteScroll, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import EmptyState from '@/components/notes/EmptyState.vue';
import ThinkingOrb from '@/components/ThinkingOrb.vue';
import UserAvatar from '@/components/UserAvatar.vue';
import { useTranslation } from '@/composables/useTranslation';
import { changing } from '@/lib/entries';
import { update as updateRole } from '@/routes/users/role';
import { index } from '@/routes/users';
import type { ManagedUser, Role, RoleOption, ScrollList } from '@/types';

/**
 * Every user with their role; the superadmin gives each one the role that fits.
 */
interface Props {
    /** All users by name, loaded page by page. */
    users: ScrollList<ManagedUser>;
    roles: RoleOption[];
}

defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Users', href: index() }],
    },
});

const { t } = useTranslation();
const page = usePage();
const currentUserId = computed(() => page.props.auth.user.id);

/** The select shows the new role at once and falls back to the old one if saving fails. */
function assignRole(user: ManagedUser, role: Role): void {
    const route = updateRole(user.id);

    router.visit(route.url, {
        method: route.method,
        data: { role },
        preserveScroll: true,
        preserveState: true,
        except: ['users'],
        optimistic: (props: Record<string, unknown>) => {
            const users = props.users as ScrollList<ManagedUser>;

            return {
                users: { ...users, data: changing(user, { role })(users.data) },
            };
        },
    });
}
</script>

<template>
    <Head :title="t('Users')" />

    <h1 class="sr-only">{{ t('Users') }}</h1>

    <!-- Two children, like every settings section: on wide screens the layout
         puts the heading on the left and everything else on the right. -->
    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            :title="t('Users')"
            :description="
                t(
                    'Give every user the role that fits their work. A new account starts as a business user.',
                )
            "
        />

        <div>
            <InfiniteScroll
                v-if="users.data.length > 0"
                data="users"
                as="ul"
                class="flex flex-col border-t border-border"
                preserve-url
            >
                <li
                    v-for="user in users.data"
                    :key="user.id"
                    class="flex flex-col gap-3 border-b border-border py-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <UserAvatar :user="user" class="size-10" />
                        <div class="min-w-0">
                            <p class="truncate font-title text-base">
                                {{ user.name }}
                            </p>
                            <p class="readout truncate text-muted-foreground">
                                {{ user.email }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1 sm:items-end">
                        <label :for="`role-${user.id}`" class="sr-only">
                            {{ t('Role of :name', { name: user.name }) }}
                        </label>
                        <!-- Nobody changes their own role, so the last superadmin always stays. -->
                        <select
                            :id="`role-${user.id}`"
                            class="band-type h-11 w-full border border-input bg-card px-3 transition-colors duration-200 focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/50 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-60 sm:w-48 lg:cursor-pointer"
                            :value="user.role ?? ''"
                            :disabled="user.id === currentUserId"
                            :aria-describedby="
                                user.id === currentUserId
                                    ? `role-${user.id}-hint`
                                    : undefined
                            "
                            @change="
                                assignRole(
                                    user,
                                    ($event.target as HTMLSelectElement)
                                        .value as Role,
                                )
                            "
                        >
                            <option v-if="user.role === null" value="" disabled>
                                {{ t('No role') }}
                            </option>
                            <option
                                v-for="role in roles"
                                :key="role.value"
                                :value="role.value"
                            >
                                {{ role.label }}
                            </option>
                        </select>
                        <p
                            v-if="user.id === currentUserId"
                            :id="`role-${user.id}-hint`"
                            class="readout text-muted-foreground"
                        >
                            {{ t('You cannot change your own role.') }}
                        </p>
                    </div>
                </li>

                <template #loading>
                    <li
                        class="flex items-center justify-center gap-3 py-4 text-muted-foreground"
                    >
                        <ThinkingOrb state="searching" />
                        <span class="band-type">{{ t('Loading more') }}</span>
                    </li>
                </template>
            </InfiniteScroll>

            <EmptyState
                v-else
                :title="t('No users')"
                :description="t('Accounts appear here once people register.')"
            />
        </div>
    </div>
</template>
