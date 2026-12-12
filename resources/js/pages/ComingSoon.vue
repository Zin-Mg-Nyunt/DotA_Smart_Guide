<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

defineProps<{
    section: 'heroes' | 'items' | 'match' | 'compare';
}>();

const { t } = useI18n();
</script>

<template>
    <div class="py-16 text-center">
        <Head :title="t(`sections.${section}`)" />

        <h1 class="mb-3 text-3xl font-bold">{{ t(`sections.${section}`) }}</h1>
        <p class="mb-6 text-muted-foreground">{{ t('comingSoon.body') }}</p>
        <Button variant="outline" as-child>
            <Link :href="home()">{{ t('comingSoon.back') }}</Link>
        </Button>
    </div>
</template>
