<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { usePreferences } from '@/composables/usePreferences';
import type { Locale } from '@/lib/i18n';

const page = usePage();
const { t } = useI18n();
const { setLocale } = usePreferences();

const options: { code: Locale; label: string }[] = [
    { code: 'my', label: 'မြန်မာ' },
    { code: 'en', label: 'EN' },
];
</script>

<template>
    <div
        class="flex overflow-hidden rounded-md border"
        role="group"
        :aria-label="t('nav.language')"
    >
        <button
            v-for="option in options"
            :key="option.code"
            type="button"
            class="px-2.5 py-1 text-sm font-semibold transition-colors"
            :class="
                page.props.locale === option.code
                    ? 'bg-primary text-primary-foreground'
                    : 'hover:bg-secondary'
            "
            :aria-pressed="page.props.locale === option.code"
            @click="setLocale(option.code)"
        >
            {{ option.label }}
        </button>
    </div>
</template>
