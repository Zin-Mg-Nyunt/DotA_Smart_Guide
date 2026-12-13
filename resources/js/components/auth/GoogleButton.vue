<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { redirect } from '@/routes/google';

const { t } = useI18n();
</script>

<template>
    <div class="space-y-4">
        <p class="flex items-center gap-3 text-xs text-muted-foreground">
            <span class="h-px flex-1 bg-border" />
            {{ t('auth.or') }}
            <span class="h-px flex-1 bg-border" />
        </p>
        <!-- A full page visit: Google is another site. -->
        <Button variant="outline" class="h-11 w-full font-bold" as-child>
            <a :href="redirect.url()">{{ t('auth.google') }}</a>
        </Button>
    </div>
</template>
