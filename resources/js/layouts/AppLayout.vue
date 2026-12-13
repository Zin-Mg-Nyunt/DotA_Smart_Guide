<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppHeader from '@/components/app/AppHeader.vue';
import BottomNav from '@/components/app/BottomNav.vue';
import FeedbackDialog from '@/components/feedback/FeedbackDialog.vue';
import { Toaster } from '@/components/ui/sonner';
import { useInstallPrompt } from '@/composables/useInstallPrompt';
import { useLocaleSync } from '@/composables/useLocaleSync';
import { privacy } from '@/routes';

useLocaleSync();

const { t } = useI18n();
const { canInstall, install } = useInstallPrompt();
</script>

<template>
    <div class="flex min-h-svh flex-col pb-16 lg:pb-0">
        <AppHeader />

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 lg:py-10">
            <slot />
        </main>

        <footer class="border-t bg-chrome">
            <p
                class="mx-auto max-w-7xl px-4 py-4 text-sm text-muted-foreground"
            >
                DotA Smart Guide · {{ t('footer.tagline') }} ·
                <Link :href="privacy()" class="underline hover:text-primary">
                    {{ t('privacy.title') }}
                </Link>
                <button
                    v-if="canInstall"
                    type="button"
                    class="ml-3 rounded-md border px-3 py-1 hover:text-primary"
                    @click="install"
                >
                    {{ t('footer.install') }}
                </button>
            </p>
        </footer>

        <BottomNav />
        <FeedbackDialog />
        <Toaster />
    </div>
</template>
