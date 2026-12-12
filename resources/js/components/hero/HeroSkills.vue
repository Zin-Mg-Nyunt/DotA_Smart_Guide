<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import StatusBadge from '@/components/game/StatusBadge.vue';
import TrText from '@/components/game/TrText.vue';
import type { Skill } from '@/types/catalog';

defineProps<{ skills: Skill[] }>();

const { t } = useI18n();
</script>

<template>
    <div class="grid gap-4 lg:grid-cols-2">
        <article
            v-for="skill in skills"
            :key="skill.code"
            class="rounded-lg border bg-card p-4"
        >
            <header class="mb-2 flex items-start justify-between gap-2">
                <div>
                    <h3 class="font-bold">{{ skill.name }}</h3>
                    <p class="text-xs text-muted-foreground">
                        <span v-if="skill.hotkey">
                            {{ t('hero.hotkey') }} {{ skill.hotkey }} ·
                        </span>
                        <span v-if="skill.requiredLevel">
                            {{
                                t('hero.requiredLevel', {
                                    level: skill.requiredLevel,
                                })
                            }}
                        </span>
                    </p>
                </div>
                <StatusBadge v-if="skill.status" :status="skill.status" />
            </header>
            <TrText
                v-if="skill.description"
                :field="{ en: skill.description }"
                class="block text-sm whitespace-pre-line"
            />
            <div v-if="skill.values.length" class="mt-2 overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-muted-foreground">
                            <th class="text-left font-normal">
                                {{ t('stats.level') }}
                            </th>
                            <th
                                v-for="(_, i) in skill.values[0].values"
                                :key="i"
                                class="px-2 text-right font-normal"
                            >
                                {{ i + 1 }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in skill.values"
                            :key="row.label"
                            class="border-t"
                        >
                            <th class="py-1 text-left font-normal">
                                {{ row.label }}
                            </th>
                            <td
                                v-for="(value, i) in row.values"
                                :key="i"
                                class="px-2 text-right"
                            >
                                {{ value ?? '–' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </article>
    </div>
</template>
