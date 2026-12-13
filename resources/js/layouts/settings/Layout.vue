<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { logout } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

const { t } = useI18n();
const { isCurrentUrl } = useCurrentUrl();

const handleLogout = () => {
    router.flushAll();
};
</script>

<template>
    <div
        class="mx-auto grid max-w-5xl grid-cols-1 gap-6 lg:grid-cols-[13rem_1fr]"
    >
        <aside>
            <h1 class="mb-3 text-2xl font-bold">{{ t('settings.title') }}</h1>
            <nav
                class="flex flex-wrap gap-1 lg:flex-col lg:flex-nowrap"
                :aria-label="t('settings.title')"
            >
                <Link
                    :href="editProfile()"
                    class="rounded-md px-3 py-2 whitespace-nowrap hover:bg-secondary"
                    :class="{
                        'bg-secondary text-primary':
                            isCurrentUrl(editProfile()),
                    }"
                >
                    {{ t('settings.profile') }}
                </Link>
                <Link
                    :href="`${editProfile.url()}#preferences`"
                    class="rounded-md px-3 py-2 whitespace-nowrap hover:bg-secondary"
                >
                    {{ t('settings.preferences') }}
                </Link>
                <Link
                    :href="editSecurity()"
                    class="rounded-md px-3 py-2 whitespace-nowrap hover:bg-secondary"
                    :class="{
                        'bg-secondary text-primary':
                            isCurrentUrl(editSecurity()),
                    }"
                >
                    {{ t('settings.password') }}
                </Link>
                <Link
                    :href="logout()"
                    as="button"
                    class="rounded-md px-3 py-2 text-left whitespace-nowrap text-scourge-text hover:bg-secondary"
                    @click="handleLogout"
                >
                    {{ t('nav.logout') }}
                </Link>
            </nav>
        </aside>

        <div class="space-y-5">
            <slot />
        </div>
    </div>
</template>
