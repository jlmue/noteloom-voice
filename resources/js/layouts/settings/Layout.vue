<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useTranslation } from '@/composables/useTranslation';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { index as archiveIndex } from '@/routes/archive';
import { edit as editProfile } from '@/routes/profile';
import { index as rolesIndex } from '@/routes/roles';
import { edit as editSecurity } from '@/routes/security';
import { index as usersIndex } from '@/routes/users';
import type { NavItem } from '@/types';

const { t } = useTranslation();
const page = usePage();

const accountNavItems: NavItem[] = [
    {
        title: t('Profile'),
        href: editProfile(),
    },
    {
        title: t('Security'),
        href: editSecurity(),
    },
    {
        title: t('Appearance'),
        href: editAppearance(),
    },
    {
        title: t('Archive'),
        href: archiveIndex(),
    },
];

/** Users and roles appear only for those allowed to open them. */
const sidebarNavItems = computed<NavItem[]>(() => {
    const can = page.props.auth.can;

    return [
        ...accountNavItems,
        ...(can.manageUsers ? [{ title: t('Users'), href: usersIndex() }] : []),
        ...(can.viewRoles ? [{ title: t('Roles'), href: rolesIndex() }] : []),
    ];
});

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="px-4 py-6 lg:p-0">
        <Heading
            :title="t('Settings')"
            :description="t('Manage your profile and account settings')"
        />

        <div class="flex flex-col lg:flex-row lg:gap-x-12">
            <!-- Wide screens: the navigation stays in view beside the sections. -->
            <aside
                class="w-full max-w-xl lg:sticky lg:top-24 lg:w-44 lg:shrink-0 lg:self-start"
            >
                <nav
                    class="flex flex-col space-y-1 space-x-0 lg:-mt-2"
                    :aria-label="t('Settings')"
                >
                    <Button
                        v-for="item in sidebarNavItems"
                        :key="toUrl(item.href)"
                        variant="ghost"
                        :class="[
                            'w-full justify-start lg:h-11 lg:gap-1.5 lg:px-0 lg:font-title lg:text-xs lg:font-normal lg:tracking-[0.16em] lg:uppercase lg:hover:bg-transparent',
                            isCurrentOrParentUrl(item.href)
                                ? 'bg-muted lg:bg-transparent'
                                : 'lg:text-muted-foreground lg:hover:text-foreground',
                        ]"
                        as-child
                    >
                        <Link
                            :href="item.href"
                            :aria-current="
                                isCurrentOrParentUrl(item.href)
                                    ? 'page'
                                    : undefined
                            "
                        >
                            <!-- The star always takes its place, so a label never moves when it is chosen. -->
                            <span
                                class="hidden text-signal lg:inline"
                                :class="
                                    isCurrentOrParentUrl(item.href)
                                        ? 'opacity-100'
                                        : 'opacity-0'
                                "
                                aria-hidden="true"
                                >✦</span
                            >
                            <component :is="item.icon" class="h-4 w-4" />
                            {{ item.title }}
                        </Link>
                    </Button>
                </nav>
            </aside>

            <Separator class="my-6 lg:hidden" />

            <!--
                Wide screens: every section is a row with its heading on the left
                and its form, held to a readable width, on the right; hairlines
                part the rows.
            -->
            <div class="flex-1 md:max-w-2xl lg:max-w-none lg:min-w-0">
                <section
                    class="max-w-xl space-y-12 lg:max-w-none lg:space-y-10 lg:[&>div]:grid lg:[&>div]:grid-cols-[15rem_minmax(0,30rem)] lg:[&>div]:items-start lg:[&>div]:gap-x-12 lg:[&>div]:border-b lg:[&>div]:pb-10 lg:[&>div:last-child]:border-b-0 lg:[&>div:last-child]:pb-0"
                >
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
