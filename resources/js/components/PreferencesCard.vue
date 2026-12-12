<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { usePreferences } from '@/composables/usePreferences';
import type { Locale } from '@/lib/i18n';

const page = usePage();
const { t } = useI18n();
const { setLocale, setGameVersion } = usePreferences();

const languages: { code: Locale; label: string }[] = [
    { code: 'my', label: 'မြန်မာ' },
    { code: 'en', label: 'English' },
];

const optionClass =
    'flex cursor-pointer items-center gap-3 rounded-md border px-4 py-3 has-checked:border-primary has-checked:bg-primary/10';
</script>

<template>
    <section
        id="preferences"
        class="scroll-mt-24 space-y-4 rounded-lg border bg-card p-5"
    >
        <h2 class="text-lg font-bold text-primary">
            {{ t('settings.preferencesTitle') }}
        </h2>

        <fieldset>
            <legend class="mb-2 text-sm text-muted-foreground">
                {{ t('settings.language') }}
            </legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <label
                    v-for="language in languages"
                    :key="language.code"
                    :class="optionClass"
                >
                    <input
                        type="radio"
                        name="locale"
                        class="accent-primary"
                        :value="language.code"
                        :checked="page.props.locale === language.code"
                        @change="setLocale(language.code)"
                    />
                    {{ language.label }}
                </label>
            </div>
        </fieldset>

        <fieldset>
            <legend class="mb-2 text-sm text-muted-foreground">
                {{ t('settings.defaultVersion') }}
            </legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <label
                    v-for="version in page.props.gameVersions"
                    :key="version.code"
                    :class="optionClass"
                >
                    <input
                        type="radio"
                        name="game_version"
                        class="accent-primary"
                        :value="version.code"
                        :checked="page.props.gameVersion === version.code"
                        @change="setGameVersion(version.code)"
                    />
                    {{ version.label }}
                </label>
            </div>
        </fieldset>
    </section>
</template>
