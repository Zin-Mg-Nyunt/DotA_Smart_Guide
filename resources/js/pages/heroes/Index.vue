<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import { useI18n } from 'vue-i18n';
import AttributeIcon from '@/components/game/AttributeIcon.vue';
import HeroPortrait from '@/components/game/HeroPortrait.vue';
import NoResults from '@/components/game/NoResults.vue';
import { Input } from '@/components/ui/input';
import { useTr } from '@/composables/useTr';
import { filterHeroes } from '@/lib/catalog';
import type { HeroFilters } from '@/lib/catalog';
import { show } from '@/routes/heroes';
import type { Attribute, HeroRow } from '@/types/catalog';

const props = defineProps<{ heroes: HeroRow[] }>();

const { t } = useI18n();
const { tr } = useTr();

const filters = reactive<HeroFilters>({
    query: '',
    attribute: null,
    role: null,
    attackType: null,
    faction: null,
});

const attributes: Attribute[] = ['STR', 'AGI', 'INT'];

const roles = computed(() => {
    const found = new Map<string, HeroRow['roles'][number]>();
    props.heroes.forEach((hero) =>
        hero.roles.forEach((role) => found.set(role.en ?? '', role)),
    );

    return [...found.values()].sort((a, b) =>
        (a.en ?? '').localeCompare(b.en ?? ''),
    );
});

const factions = ['Sentinel', 'Scourge'] as const;

const shown = computed(() => filterHeroes(props.heroes, filters));

const chip = (active: boolean) =>
    active
        ? 'border-primary bg-secondary text-primary'
        : 'border-border hover:bg-secondary';
</script>

<template>
    <div class="space-y-4">
        <Head :title="t('sections.heroes')" />

        <div>
            <h1 class="text-2xl font-bold">{{ t('sections.heroes') }}</h1>
            <p class="text-sm text-muted-foreground">
                {{ t('catalog.heroCount', { count: shown.length }) }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2 rounded-lg border bg-card p-3">
            <Input
                v-model="filters.query"
                type="search"
                class="min-w-56 flex-1"
                :placeholder="t('catalog.searchHero')"
                :aria-label="t('catalog.searchHero')"
            />
            <div class="flex gap-1">
                <button
                    v-for="attribute in attributes"
                    :key="attribute"
                    type="button"
                    class="rounded-full border px-3 text-sm font-bold"
                    :class="chip(filters.attribute === attribute)"
                    :aria-pressed="filters.attribute === attribute"
                    @click="
                        filters.attribute =
                            filters.attribute === attribute ? null : attribute
                    "
                >
                    <AttributeIcon :attribute="attribute" class="size-5" />
                </button>
            </div>
            <select
                v-model="filters.faction"
                class="rounded-md border bg-background px-2 text-sm"
                :aria-label="t('catalog.faction')"
            >
                <option :value="null">{{ t('catalog.allFactions') }}</option>
                <option v-for="name in factions" :key="name" :value="name">
                    {{ name }}
                </option>
            </select>
            <select
                v-model="filters.role"
                class="rounded-md border bg-background px-2 text-sm"
                :aria-label="t('catalog.role')"
            >
                <option :value="null">{{ t('catalog.allRoles') }}</option>
                <option v-for="role in roles" :key="role.en!" :value="role.en">
                    {{ tr(role).text }}
                </option>
            </select>
            <select
                v-model="filters.attackType"
                class="rounded-md border bg-background px-2 text-sm"
                :aria-label="t('catalog.attackType')"
            >
                <option :value="null">{{ t('catalog.meleeAndRanged') }}</option>
                <option value="MELEE">{{ t('catalog.MELEE') }}</option>
                <option value="RANGED">{{ t('catalog.RANGED') }}</option>
            </select>
        </div>

        <p v-if="heroes.length === 0" class="text-muted-foreground">
            {{ t('catalog.noData') }}
        </p>
        <NoResults v-else-if="shown.length === 0" />

        <ul
            v-else
            class="grid gap-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5"
        >
            <li v-for="hero in shown" :key="hero.code">
                <Link
                    :href="show.url(hero.code)"
                    class="flex h-full items-center gap-3 rounded-lg border bg-card p-2 transition-colors hover:border-primary/60"
                >
                    <HeroPortrait
                        :name="hero.name"
                        :icon="hero.icon"
                        :tone="
                            hero.attribute.toLowerCase() as
                                | 'str'
                                | 'agi'
                                | 'int'
                        "
                        class="size-14"
                    />
                    <span class="min-w-0">
                        <span class="block truncate font-bold">
                            {{ hero.name }}
                        </span>
                        <span
                            class="block truncate text-xs text-muted-foreground"
                        >
                            {{ hero.aliases[0] }}
                        </span>
                        <span class="flex items-center gap-1 text-xs">
                            <AttributeIcon
                                :attribute="hero.attribute"
                                class="size-4"
                            />
                            {{ t(`catalog.${hero.attackType}`) }}
                        </span>
                    </span>
                </Link>
            </li>
        </ul>
    </div>
</template>
