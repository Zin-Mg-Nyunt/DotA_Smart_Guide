<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import FeedbackFlag from '@/components/feedback/FeedbackFlag.vue';
import DerivedNote from '@/components/game/DerivedNote.vue';
import HeroPortrait from '@/components/game/HeroPortrait.vue';
import { show } from '@/routes/heroes';
import type { HeroHeader, Matchup, MatchupsData } from '@/types/catalog';

const props = defineProps<{
    matchups: MatchupsData;
    hero: HeroHeader;
}>();

const { t, te, locale } = useI18n();

const columns = ['countered_by', 'good_against'] as const;

const label = (code: string | null) => {
    if (!code) {
        return '';
    }

    if (locale.value === 'my' && props.matchups.labels[code]) {
        return props.matchups.labels[code];
    }

    return te(`matchup.label.${code}`) ? t(`matchup.label.${code}`) : code;
};

const reasons = (matchup: Matchup) =>
    locale.value === 'my' && matchup.reasons.my.length
        ? matchup.reasons.my
        : matchup.reasons.en;
</script>

<template>
    <div class="space-y-3">
        <div class="grid gap-4 md:grid-cols-2">
            <section
                v-for="column in columns"
                :key="column"
                class="rounded-lg border bg-card p-4"
            >
                <h2 class="mb-2 font-bold text-primary">
                    {{ t(`matchup.${column}`) }}
                </h2>
                <ul class="space-y-2">
                    <li
                        v-for="matchup in matchups[column]"
                        :key="matchup.code"
                        class="rounded-md border p-2"
                    >
                        <div class="flex items-center gap-2">
                            <HeroPortrait
                                :name="matchup.name"
                                :icon="matchup.icon"
                                :tone="
                                    column === 'countered_by'
                                        ? 'scourge'
                                        : 'sentinel'
                                "
                                class="size-9 text-xs"
                            />
                            <div class="min-w-0 flex-1">
                                <Link
                                    :href="show.url(matchup.code)"
                                    class="font-bold hover:text-primary"
                                >
                                    {{ matchup.name }}
                                </Link>
                                <p class="text-xs text-muted-foreground">
                                    {{ label(matchup.label) }}
                                    <span v-if="matchup.basis">
                                        ·
                                        {{
                                            t(`matchup.basis.${matchup.basis}`)
                                        }}
                                    </span>
                                </p>
                            </div>
                            <b
                                :class="
                                    matchup.score < 0
                                        ? 'text-scourge-text'
                                        : 'text-sentinel'
                                "
                            >
                                {{ matchup.score > 0 ? '+' : ''
                                }}{{ matchup.score }}
                            </b>
                            <FeedbackFlag
                                type="matchup"
                                :code="`${hero.code}/${matchup.code}`"
                                :name="`${hero.name} vs ${matchup.name}`"
                                :icon="matchup.icon"
                            />
                        </div>
                        <details v-if="reasons(matchup).length" class="mt-1">
                            <summary
                                class="cursor-pointer text-xs text-muted-foreground"
                            >
                                {{ t('matchup.why') }}
                            </summary>
                            <ul class="mt-1 space-y-1 text-xs">
                                <li
                                    v-for="reason in reasons(matchup)"
                                    :key="reason"
                                >
                                    {{ reason }}
                                </li>
                            </ul>
                        </details>
                    </li>
                </ul>
            </section>
        </div>
        <DerivedNote />
    </div>
</template>
