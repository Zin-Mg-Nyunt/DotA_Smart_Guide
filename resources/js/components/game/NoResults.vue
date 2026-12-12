<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { SearchX } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { usePreferences } from '@/composables/usePreferences';

const page = usePage();
const { t } = useI18n();
const { setGameVersion } = usePreferences();

const others = computed(() =>
    page.props.gameVersions.filter((v) => v.code !== page.props.gameVersion),
);
</script>

<template>
    <div class="rounded-lg border bg-card p-6 text-center">
        <SearchX class="mx-auto mb-3 size-8 text-muted-foreground" />
        <p class="font-bold">{{ t('catalog.noResults') }}</p>
        <template v-if="others.length">
            <p class="mt-1 text-sm text-muted-foreground">
                {{ t('catalog.tryOtherVersion') }}
            </p>
            <div class="mt-3 flex justify-center gap-2">
                <Button
                    v-for="version in others"
                    :key="version.code"
                    variant="outline"
                    @click="setGameVersion(version.code)"
                >
                    {{ version.label }}
                </Button>
            </div>
        </template>
    </div>
</template>
