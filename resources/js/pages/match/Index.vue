<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import HeroBuilds from '@/components/hero/HeroBuilds.vue';
import HeroPicker from '@/components/game/HeroPicker.vue';
import HeroSlot from '@/components/game/HeroSlot.vue';
import MatchResultView from '@/components/match/MatchResultView.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { recommend } from '@/routes/match';
import type { Builds, HeroRow, RecipeNodeData } from '@/types/catalog';
import type { Lineup, MatchResult } from '@/types/match';

const props = defineProps<{
    heroes: HeroRow[];
    lineup: Lineup;
    invalidLineup: boolean;
    result?: MatchResult | null;
    recipes?: Record<string, RecipeNodeData>;
    /** Base build shown when the recommendation failed. */
    fallbackBuild?: Builds;
}>();

const { t } = useI18n();

const MAX = { allies: 4, enemies: 5 } as const;
type Team = keyof typeof MAX;

const form = useForm(() => ({
    me: props.lineup.me,
    allies: [...props.lineup.allies],
    enemies: [...props.lineup.enemies],
}));

// The page component is reused after a redirect or a version switch.
watch(
    () => props.lineup,
    (lineup) => {
        form.me = lineup.me;
        form.allies = [...lineup.allies];
        form.enemies = [...lineup.enemies];
    },
);

const byCode = computed(
    () => new Map(props.heroes.map((hero) => [hero.code, hero])),
);

const taken = computed(() =>
    [form.me, ...form.allies, ...form.enemies].filter(
        (code): code is string => code !== null,
    ),
);

const ready = computed(() => form.me !== null && form.enemies.length > 0);

/** The shown result belongs to another lineup than the one on screen. */
const stale = computed(
    () =>
        !!props.result &&
        JSON.stringify([form.me, form.allies, form.enemies]) !==
            JSON.stringify([
                props.lineup.me,
                props.lineup.allies,
                props.lineup.enemies,
            ]),
);

const pickerOpen = ref(false);
const target = ref<{ team: Team | 'me'; index: number }>({
    team: 'me',
    index: 0,
});

const openPicker = (team: Team | 'me', index = 0) => {
    target.value = { team, index };
    pickerOpen.value = true;
};

const pick = (code: string) => {
    const { team, index } = target.value;

    if (team === 'me') {
        form.me = code;

        return;
    }

    const next = [...form[team]];
    next[index] = code;
    form[team] = next;
};

const removeAt = (team: Team, index: number) => {
    form[team] = form[team].filter((_, i) => i !== index);
};

/** Filled slots, then one empty slot per free place. */
const slots = (team: Team) =>
    Array.from({ length: MAX[team] }, (_, i) => form[team][i]);

const submit = () => form.post(recommend.url(), { preserveScroll: true });
</script>

<template>
    <div class="space-y-4">
        <Head :title="t('sections.match')" />

        <div>
            <h1 class="text-2xl font-bold">{{ t('sections.match') }}</h1>
            <p class="text-sm text-muted-foreground">{{ t('match.intro') }}</p>
        </div>

        <p v-if="!heroes.length" class="text-muted-foreground">
            {{ t('catalog.noData') }}
        </p>

        <form
            v-else
            class="space-y-4 rounded-lg border bg-card p-4"
            @submit.prevent="submit"
        >
            <div>
                <h2 class="mb-2 text-sm font-bold">{{ t('match.me') }}</h2>
                <HeroSlot
                    :hero="form.me ? byCode.get(form.me) : undefined"
                    :label="t('match.pickMe')"
                    @open="openPicker('me')"
                />
            </div>
            <div v-for="team in ['allies', 'enemies'] as const" :key="team">
                <h2 class="mb-2 text-sm font-bold">{{ t(`match.${team}`) }}</h2>
                <div class="flex flex-wrap gap-2">
                    <HeroSlot
                        v-for="(code, i) in slots(team)"
                        :key="i"
                        :hero="code ? byCode.get(code) : undefined"
                        :label="t('match.add')"
                        :tone="team === 'enemies' ? 'scourge' : 'sentinel'"
                        removable
                        @open="openPicker(team, Math.min(i, form[team].length))"
                        @remove="removeAt(team, i)"
                    />
                </div>
            </div>

            <Alert v-if="invalidLineup || form.hasErrors" variant="destructive">
                <AlertDescription>{{ t('match.invalid') }}</AlertDescription>
            </Alert>

            <div class="flex flex-wrap items-center gap-3">
                <Button type="submit" :disabled="!ready || form.processing">
                    {{ t('match.recommend') }}
                </Button>
                <p v-if="!ready" class="text-xs text-muted-foreground">
                    {{ t('match.need') }}
                </p>
                <p v-if="stale" class="text-xs text-primary">
                    {{ t('match.stale') }}
                </p>
            </div>
        </form>

        <HeroPicker
            v-model:open="pickerOpen"
            :heroes="heroes"
            :taken="taken"
            :title="
                target.team === 'me'
                    ? t('match.pickMe')
                    : t(`match.${target.team}`)
            "
            @pick="pick"
        />

        <template v-if="fallbackBuild">
            <Alert>
                <AlertDescription>{{ t('match.fallback') }}</AlertDescription>
            </Alert>
            <HeroBuilds :builds="fallbackBuild" :hero-code="lineup.me!" />
        </template>

        <MatchResultView
            v-if="result"
            :result="result"
            :lineup="lineup"
            :recipes="recipes"
            :class="stale ? 'opacity-50' : ''"
        />
    </div>
</template>
