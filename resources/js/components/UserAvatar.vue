<script setup lang="ts">
import { UserRound } from '@lucide/vue';
import type { User } from '@/types';

/**
 * The round profile picture of a user, or a portrait silhouette without one.
 * The size comes from the class the parent gives it, for example `size-11`; the colour follows the
 * surrounding text, so the placeholder reads ink on the page and off-white on the dark band.
 */
interface Props {
    user: Pick<User, 'name' | 'avatar'>;
}

defineProps<Props>();
</script>

<template>
    <span
        class="relative flex shrink-0 overflow-hidden rounded-full border border-current/20 bg-current/4"
    >
        <img
            v-if="user.avatar"
            :src="user.avatar"
            alt=""
            class="size-full object-cover"
        />
        <!-- Shoulders run into the edge like a cropped portrait; a 1.25px line at every size, like the hairlines. -->
        <UserRound
            v-else
            class="size-full translate-y-[9%] opacity-60"
            :stroke-width="1.25"
            absolute-stroke-width
            aria-hidden="true"
        />
    </span>
</template>
