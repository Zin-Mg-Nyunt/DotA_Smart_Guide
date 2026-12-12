<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { usePreferences } from '@/composables/usePreferences';

const page = usePage();
const { t } = useI18n();
const { setGameVersion } = usePreferences();

const onChange = (event: Event) => {
    setGameVersion((event.target as HTMLSelectElement).value);
};
</script>

<template>
    <label class="flex items-center gap-2 text-sm">
        <span class="hidden text-muted-foreground xl:inline">
            {{ t('nav.version') }}
        </span>
        <select
            class="rounded-md border bg-card px-2 py-1 text-sm font-semibold"
            :aria-label="t('nav.version')"
            :value="page.props.gameVersion"
            @change="onChange"
        >
            <option
                v-for="version in page.props.gameVersions"
                :key="version.code"
                :value="version.code"
            >
                {{ version.label }}
            </option>
        </select>
    </label>
</template>
