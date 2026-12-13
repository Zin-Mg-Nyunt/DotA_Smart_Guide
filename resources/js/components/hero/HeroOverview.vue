<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import FeedbackFlag from '@/components/feedback/FeedbackFlag.vue';
import DerivedNote from '@/components/game/DerivedNote.vue';
import StatusBadge from '@/components/game/StatusBadge.vue';
import TrText from '@/components/game/TrText.vue';
import type { HeroHeader, HeroOverviewData } from '@/types/catalog';

defineProps<{ overview: HeroOverviewData; hero: HeroHeader }>();

const { t } = useI18n();

const columns = ['strengths', 'weaknesses', 'playstyle'] as const;
</script>

<template>
    <div class="space-y-4">
        <section class="rounded-lg border bg-card p-4">
            <div class="mb-2 flex items-center justify-between gap-2">
                <h2 class="font-bold text-primary">{{ t('hero.summary') }}</h2>
                <span class="flex items-center gap-1">
                    <StatusBadge
                        v-if="overview.status"
                        :status="overview.status"
                    />
                    <FeedbackFlag
                        type="hero"
                        :code="hero.code"
                        :name="hero.name"
                        :icon="hero.icon"
                    />
                </span>
            </div>
            <TrText :field="overview.summary" class="block text-sm" />
            <DerivedNote class="mt-2" />
        </section>

        <div class="grid gap-4 md:grid-cols-2">
            <template v-for="column in columns" :key="column">
                <section
                    v-if="overview[column].length"
                    class="rounded-lg border bg-card p-4"
                >
                    <h2 class="mb-2 font-bold text-primary">
                        {{ t(`hero.${column}`) }}
                    </h2>
                    <ul class="space-y-2 text-sm">
                        <li v-for="(claim, i) in overview[column]" :key="i">
                            • <TrText :field="claim" />
                            <StatusBadge
                                v-if="claim.status"
                                :status="claim.status"
                            />
                        </li>
                    </ul>
                </section>
            </template>
        </div>
    </div>
</template>
