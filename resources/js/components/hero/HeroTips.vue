<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import StatusBadge from '@/components/game/StatusBadge.vue';
import type { CommunityLine, Tip } from '@/types/catalog';

defineProps<{ tips: Tip[]; lines: CommunityLine[] }>();

const { t } = useI18n();
</script>

<template>
    <div class="space-y-4">
        <section v-if="lines.length" class="rounded-lg border bg-card p-4">
            <h2 class="mb-2 font-bold text-primary">
                {{ t('hero.communityLines') }}
            </h2>
            <ul class="space-y-2 text-sm">
                <li
                    v-for="line in lines"
                    :key="line.topic"
                    class="rounded-md border p-2"
                >
                    <b>{{ t(`hero.topics.${line.topic}`) }}</b>
                    <span lang="en"> · {{ line.text }}</span>
                    <StatusBadge v-if="line.status" :status="line.status" />
                </li>
            </ul>
        </section>

        <section class="rounded-lg border bg-card p-4">
            <h2 class="mb-1 font-bold text-primary">{{ t('hero.mapTips') }}</h2>
            <p class="mb-2 text-xs text-muted-foreground">
                {{ t('hero.tipsEnglish') }}
            </p>
            <p v-if="!tips.length" class="text-sm text-muted-foreground">
                {{ t('hero.noTips') }}
            </p>
            <ul v-else class="space-y-2 text-sm">
                <li
                    v-for="(tip, i) in tips"
                    :key="i"
                    class="rounded-md border p-2"
                    lang="en"
                >
                    {{ tip.text }}
                    <StatusBadge v-if="tip.status" :status="tip.status" />
                </li>
            </ul>
        </section>
    </div>
</template>
