<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import LanguageSwitch from '@/components/LanguageSwitch.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10"
    >
        <!-- A wide screen gets a slightly wider column, a larger wordmark and more air; the form stays one calm column. -->
        <div class="w-full max-w-sm lg:max-w-md">
            <div class="flex flex-col gap-8 lg:gap-10">
                <div class="flex flex-col items-center gap-4 lg:gap-6">
                    <Link
                        :href="home()"
                        class="flex flex-col items-center gap-2 font-medium"
                    >
                        <span class="font-display text-3xl lg:text-5xl">
                            NoteLoom<span class="text-signal" aria-hidden="true"
                                >✦</span
                            >
                        </span>
                        <span class="sr-only">{{ title }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="font-title text-xl lg:text-2xl">
                            {{ title }}
                        </h1>
                        <p class="text-center text-sm text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                </div>
                <slot />
                <LanguageSwitch />
            </div>
        </div>
    </div>
</template>
