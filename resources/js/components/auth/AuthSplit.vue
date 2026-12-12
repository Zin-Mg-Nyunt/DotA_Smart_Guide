<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthCard from '@/components/auth/AuthCard.vue';
import { login, register } from '@/routes';

defineProps<{
    active: 'login' | 'register';
}>();

const { t } = useI18n();

const tabs = [
    { key: 'login', href: login },
    { key: 'register', href: register },
] as const;
</script>

<template>
    <div class="grid items-center gap-10 lg:grid-cols-2 lg:py-8">
        <section class="hidden lg:block">
            <slot name="aside" />
        </section>

        <AuthCard class="mx-auto">
            <nav
                class="mb-5 grid grid-cols-2 border-b"
                :aria-label="t('auth.tabs')"
            >
                <Link
                    v-for="tab in tabs"
                    :key="tab.key"
                    :href="tab.href()"
                    class="-mb-px border-b-2 border-transparent py-2 text-center font-semibold text-muted-foreground"
                    :class="{
                        'border-primary text-primary': active === tab.key,
                    }"
                    :aria-current="active === tab.key ? 'page' : undefined"
                >
                    {{ t(`auth.${tab.key}.title`) }}
                </Link>
            </nav>
            <slot />
        </AuthCard>
    </div>
</template>
