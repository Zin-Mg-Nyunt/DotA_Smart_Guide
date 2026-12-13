<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Briefcase, Lock, Scale, Shield, Swords, User } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useNavigation } from '@/composables/useNavigation';
import { login } from '@/routes';
import { edit as editProfile } from '@/routes/profile';

const page = usePage();
const { t } = useI18n();
const { entries, isActive } = useNavigation();

const icons = {
    heroes: Shield,
    items: Briefcase,
    match: Swords,
    compare: Scale,
};

const tabs = computed(() => [
    ...(['heroes', 'items', 'match', 'compare'] as const).map((key) => {
        const entry = entries.value.find((item) => item.key === key)!;

        return {
            ...entry,
            label: t(`nav.${key}Short`),
            icon: icons[key],
        };
    }),
    {
        key: 'account',
        href: page.props.auth.user ? editProfile.url() : login.url(),
        locked: false,
        label: t('nav.account'),
        icon: User,
    },
]);
</script>

<template>
    <nav
        class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t bg-chrome pb-[env(safe-area-inset-bottom)] lg:hidden"
        :aria-label="t('nav.main')"
    >
        <Link
            v-for="tab in tabs"
            :key="tab.key"
            :href="tab.href"
            class="flex flex-col items-center gap-0.5 py-2 text-xs text-muted-foreground"
            :class="{ 'text-primary': isActive(tab.href) }"
        >
            <span class="relative">
                <component :is="tab.icon" class="size-5" />
                <Lock
                    v-if="tab.locked"
                    class="absolute -top-1 -right-2.5 size-3"
                    :aria-label="t('nav.locked')"
                />
            </span>
            {{ tab.label }}
        </Link>
    </nav>
</template>
