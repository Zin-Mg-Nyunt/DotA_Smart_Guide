<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const sections = ['collected', 'use', 'google', 'cookies', 'delete'] as const;
</script>

<template>
    <article class="mx-auto max-w-2xl space-y-5">
        <Head :title="t('privacy.title')" />

        <h1 class="text-2xl font-bold">{{ t('privacy.title') }}</h1>
        <p class="text-sm text-muted-foreground">{{ t('privacy.intro') }}</p>

        <section v-for="section in sections" :key="section" class="space-y-1">
            <h2 class="font-bold text-primary">
                {{ t(`privacy.${section}.title`) }}
            </h2>
            <p class="text-sm">{{ t(`privacy.${section}.body`) }}</p>
        </section>
    </article>
</template>
