<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref, useTemplateRef } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import ThinkingOrb from '@/components/ThinkingOrb.vue';
import { Button } from '@/components/ui/button';
import UserAvatar from '@/components/UserAvatar.vue';
import { useTranslation } from '@/composables/useTranslation';
import { destroy, update } from '@/routes/avatar';

/** Upload, replace or remove the profile picture. It saves as soon as a file is chosen. */
const { t } = useTranslation();
const page = usePage();
const user = computed(() => page.props.auth.user);

const fileInput = useTemplateRef<HTMLInputElement>('fileInput');
const isUploading = ref(false);
const errorMessage = ref('');

function uploadPicture(event: Event): void {
    const input = event.target as HTMLInputElement;
    const picture = input.files?.[0];

    if (!picture) {
        return;
    }

    errorMessage.value = '';
    isUploading.value = true;

    router.post(
        update.url(),
        { avatar: picture },
        {
            forceFormData: true,
            preserveScroll: true,
            onError: (errors) => (errorMessage.value = errors.avatar ?? ''),
            onFinish: () => {
                isUploading.value = false;
                input.value = '';
            },
        },
    );
}

function removePicture(): void {
    router.delete(destroy.url(), { preserveScroll: true });
}
</script>

<template>
    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            :title="t('Profile picture')"
            :description="
                t(
                    'Shown in the top right corner. JPG, PNG or WebP, at most 1.9 MB.',
                )
            "
        />

        <!-- Wide screens: a gap, so the hidden error leaves no space behind. -->
        <div class="space-y-6 lg:flex lg:flex-col lg:gap-6 lg:space-y-0">
            <div class="flex items-center gap-4">
                <UserAvatar :user="user" class="size-20" />

                <div class="flex flex-wrap gap-2">
                    <input
                        ref="fileInput"
                        type="file"
                        class="sr-only"
                        accept="image/jpeg,image/png,image/webp"
                        :aria-label="t('Choose a profile picture')"
                        tabindex="-1"
                        @change="uploadPicture"
                    />
                    <Button
                        type="button"
                        class="h-11"
                        :disabled="isUploading"
                        @click="fileInput?.click()"
                    >
                        <ThinkingOrb v-if="isUploading" state="weaving" />
                        {{
                            user.avatar
                                ? t('Change picture')
                                : t('Upload picture')
                        }}
                    </Button>
                    <Button
                        v-if="user.avatar"
                        type="button"
                        variant="outline"
                        class="h-11 bg-transparent"
                        @click="removePicture"
                    >
                        {{ t('Remove') }}
                    </Button>
                </div>
            </div>

            <InputError :message="errorMessage" />
        </div>
    </div>
</template>
