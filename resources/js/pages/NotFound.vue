<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';
import { index as heroes } from '@/routes/heroes';

const { t } = useI18n();
</script>

<template>
    <div class="mx-auto max-w-md rounded-lg border bg-card p-8 text-center">
        <Head :title="t('notFound.title')" />
        <p class="font-heading text-5xl font-bold text-primary">404</p>
        <h1 class="mt-3 text-lg font-bold">{{ t('notFound.title') }}</h1>
        <p class="mt-1 text-sm text-muted-foreground">
            {{ t('notFound.body') }}
        </p>
        <div class="mt-4 flex justify-center gap-2">
            <Button as-child>
                <Link :href="home()">{{ t('common.backHome') }}</Link>
            </Button>
            <Button variant="outline" as-child>
                <Link :href="heroes()">{{ t('sections.heroes') }}</Link>
            </Button>
        </div>
    </div>
</template>
