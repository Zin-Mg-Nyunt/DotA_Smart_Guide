<script setup lang="ts">
import { Sparkles } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import FeedbackFlag from '@/components/feedback/FeedbackFlag.vue';
import StatusBadge from '@/components/game/StatusBadge.vue';
import type { Skill } from '@/types/catalog';

defineProps<{ skills: Skill[] }>();

const { t, locale } = useI18n();

function description(skill: Skill): string | null {
    return skill.description?.[locale.value === 'my' ? 'my' : 'en'] ?? null;
}
</script>

<template>
    <div class="grid gap-4 lg:grid-cols-2">
        <article
            v-for="skill in skills"
            :key="skill.code"
            class="min-w-0 rounded-lg border bg-card p-4"
        >
            <header class="mb-2 flex items-start gap-3">
                <span
                    class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-secondary"
                >
                    <img
                        v-if="skill.icon"
                        :src="skill.icon"
                        :alt="skill.name"
                        loading="lazy"
                        class="size-full object-cover"
                    />
                    <Sparkles
                        v-else
                        class="size-5 text-muted-foreground"
                        aria-hidden="true"
                    />
                </span>
                <div class="min-w-0 flex-1">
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
                        <span v-if="skill.maxLevel">
                            ·
                            {{ t('hero.maxLevel', { level: skill.maxLevel }) }}
                        </span>
                    </p>
                </div>
                <StatusBadge v-if="skill.status" :status="skill.status" />
                <FeedbackFlag
                    type="ability"
                    :code="skill.code"
                    :name="skill.name"
                    :icon="skill.icon"
                />
            </header>

            <template v-if="description(skill)">
                <p class="text-sm">{{ description(skill) }}</p>
                <p
                    v-if="
                        locale === 'my' &&
                        skill.translationStatus === 'MACHINE_TRANSLATED'
                    "
                    class="mt-1 text-xs text-muted-foreground"
                >
                    {{ t('hero.skillTranslated') }}
                </p>
            </template>

            <details
                v-if="skill.learn || skill.levels.length"
                class="mt-2 text-muted-foreground"
            >
                <summary class="cursor-pointer text-xs">
                    {{ t('hero.mapTooltip') }}
                </summary>
                <div
                    lang="en"
                    class="mt-1 space-y-2 text-sm whitespace-pre-line"
                >
                    <p>{{ skill.learn ?? skill.levels[0] }}</p>
                    <!-- The level texts mostly repeat the description. -->
                    <ul
                        v-if="
                            skill.levels.length > 1 ||
                            (skill.learn && skill.levels[0] !== skill.learn)
                        "
                        class="space-y-1"
                    >
                        <li v-for="(text, i) in skill.levels" :key="i">
                            <span
                                v-if="skill.levels.length > 1"
                                class="font-bold"
                            >
                                {{ t('stats.level') }} {{ i + 1 }}:
                            </span>
                            {{ text }}
                        </li>
                    </ul>
                </div>
            </details>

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
