<script setup lang="ts">
import { Deferred, Head, Link, usePage } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AttributeIcon from '@/components/game/AttributeIcon.vue';
import HeroPortrait from '@/components/game/HeroPortrait.vue';
import TrText from '@/components/game/TrText.vue';
import HeroBuilds from '@/components/hero/HeroBuilds.vue';
import HeroMatchups from '@/components/hero/HeroMatchups.vue';
import HeroOverview from '@/components/hero/HeroOverview.vue';
import HeroSkills from '@/components/hero/HeroSkills.vue';
import HeroStats from '@/components/hero/HeroStats.vue';
import HeroTips from '@/components/hero/HeroTips.vue';
import HeroSimulator from '@/components/simulator/HeroSimulator.vue';
import { Spinner } from '@/components/ui/spinner';
import { heroStats } from '@/lib/simulator';
import type { SimConstants, SimHero, SimItem } from '@/lib/simulator';
import { builds as buildsRoute, index, show } from '@/routes/heroes';
import type {
    Builds,
    CommunityLine,
    HeroHeader,
    HeroOverviewData,
    MatchupsData,
    Skill,
    Tip,
} from '@/types/catalog';

const props = defineProps<{
    tab: 'overview' | 'builds';
    hero: HeroHeader;
    overview: HeroOverviewData;
    /** Null when the data lacks the hero's base values or a constant. */
    simulator: { constants: SimConstants; hero: SimHero } | null;
    /** Loaded when the simulator's item picker is first opened. */
    simulatorItems?: SimItem[];
    skills: Skill[];
    matchups: MatchupsData;
    tips?: Tip[];
    communityLines?: CommunityLine[];
    /** Only sent to registered, verified users on the Builds tab. */
    builds?: Builds;
}>();

const page = usePage();
const { t } = useI18n();

const tabs = [
    'overview',
    'stats',
    'skills',
    'builds',
    'matchups',
    'tips',
] as const;
type Tab = (typeof tabs)[number];

const fromUrl = (): Tab => {
    if (props.tab === 'builds') {
        return 'builds';
    }

    const wanted = new URL(page.url, 'http://app').searchParams.get('tab');

    return (
        tabs.find((name) => name === wanted && name !== 'builds') ?? 'overview'
    );
};

const active = ref<Tab>(fromUrl());
watch(
    () => [props.hero.code, props.tab],
    () => (active.value = fromUrl()),
);

const tabClass = (name: Tab) =>
    active.value === name
        ? 'border-primary text-primary'
        : 'border-transparent hover:text-primary';

const quick = ['hp', 'mana', 'armor', 'damage', 'range', 'speed'] as const;

const levelOne = computed(() =>
    props.simulator
        ? heroStats(props.simulator.hero, props.simulator.constants, 1)
        : null,
);

const quickValue = (key: (typeof quick)[number]) => {
    const stats = levelOne.value;

    if (key === 'range' || key === 'speed') {
        return props.hero.quickStats[key] ?? '—';
    }

    if (!stats) {
        return '—';
    }

    switch (key) {
        case 'damage':
            return `${Math.round(stats.damageMin)}–${Math.round(stats.damageMax)}`;
        case 'armor':
            return stats.armor.toFixed(1);
        default:
            return Math.round(stats[key]);
    }
};
</script>

<template>
    <div class="space-y-4">
        <Head :title="hero.name" />

        <nav class="text-sm text-muted-foreground">
            <Link :href="index()" class="text-primary hover:underline">
                {{ t('sections.heroes') }}
            </Link>
            / {{ hero.name }}
        </nav>

        <header class="rounded-lg border bg-card p-4">
            <div class="flex gap-4">
                <HeroPortrait
                    :name="hero.name"
                    :icon="hero.icon"
                    :tone="
                        hero.attribute.toLowerCase() as 'str' | 'agi' | 'int'
                    "
                    class="size-16 lg:size-20"
                />
                <div class="min-w-0">
                    <h1 class="font-heading text-2xl font-bold">
                        {{ hero.name }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        {{ hero.aliases.join(' · ') }}
                    </p>
                    <p class="mt-1 flex flex-wrap gap-2 text-xs">
                        <span
                            class="flex items-center rounded-full border px-2"
                        >
                            <AttributeIcon
                                :attribute="hero.attribute"
                                class="size-4"
                            />
                        </span>
                        <span class="rounded-full border px-2">
                            {{ t(`catalog.${hero.attackType}`) }}
                        </span>
                        <span
                            v-for="role in hero.roles"
                            :key="role.en!"
                            class="rounded-full border px-2"
                        >
                            <TrText :field="role" />
                        </span>
                        <span
                            v-if="hero.faction"
                            class="rounded-full border px-2"
                        >
                            {{ hero.faction }}
                        </span>
                    </p>
                </div>
            </div>
            <dl class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-6">
                <div
                    v-for="key in quick"
                    :key="key"
                    class="rounded-md border p-2"
                >
                    <dt class="text-xs text-muted-foreground">
                        {{ t(`stats.${key}`) }}
                    </dt>
                    <dd class="font-bold">{{ quickValue(key) }}</dd>
                </div>
            </dl>
        </header>

        <div
            :class="{ 'lg:grid lg:grid-cols-[1fr_22rem] lg:gap-4': simulator }"
        >
            <div class="min-w-0 space-y-4 pb-20 lg:pb-0">
                <div class="flex gap-1 overflow-x-auto border-b">
                    <template v-for="name in tabs" :key="name">
                        <Link
                            v-if="name === 'builds'"
                            :href="buildsRoute.url(hero.code)"
                            class="flex items-center gap-1 border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap"
                            :class="tabClass(name)"
                            :title="
                                page.props.auth.can.viewBuildRecommendations
                                    ? undefined
                                    : t('nav.locked')
                            "
                        >
                            {{ t(`hero.tabs.${name}`) }}
                            <Lock
                                v-if="
                                    !page.props.auth.can
                                        .viewBuildRecommendations
                                "
                                class="size-3.5"
                                :aria-label="t('nav.locked')"
                            />
                        </Link>
                        <Link
                            v-else-if="tab === 'builds'"
                            :href="
                                show.url(hero.code, { query: { tab: name } })
                            "
                            class="border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap"
                            :class="tabClass(name)"
                        >
                            {{ t(`hero.tabs.${name}`) }}
                        </Link>
                        <button
                            v-else
                            type="button"
                            class="border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap"
                            :class="tabClass(name)"
                            :aria-pressed="active === name"
                            @click="active = name"
                        >
                            {{ t(`hero.tabs.${name}`) }}
                        </button>
                    </template>
                </div>

                <HeroOverview
                    v-if="active === 'overview'"
                    :overview="overview"
                    :hero="hero"
                />
                <HeroStats
                    v-else-if="active === 'stats' && simulator"
                    :key="hero.code"
                    :hero="simulator.hero"
                    :constants="simulator.constants"
                    :header="hero"
                />
                <HeroSkills v-else-if="active === 'skills'" :skills="skills" />
                <HeroMatchups
                    v-else-if="active === 'matchups'"
                    :matchups="matchups"
                    :hero="hero"
                />
                <HeroBuilds
                    v-else-if="active === 'builds' && builds"
                    :builds="builds"
                    :hero-code="hero.code"
                />
                <Deferred
                    v-else-if="active === 'tips'"
                    :data="['tips', 'communityLines']"
                >
                    <template #fallback><Spinner /></template>
                    <HeroTips
                        :tips="tips ?? []"
                        :lines="communityLines ?? []"
                    />
                </Deferred>
            </div>
            <HeroSimulator
                v-if="simulator"
                :key="`${hero.code}-${page.props.gameVersion}`"
                :hero="simulator.hero"
                :constants="simulator.constants"
                :items="simulatorItems"
                :header="hero"
            />
        </div>
    </div>
</template>
