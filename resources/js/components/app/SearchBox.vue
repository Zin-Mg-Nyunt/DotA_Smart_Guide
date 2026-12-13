<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Input } from '@/components/ui/input';
import { matchesName } from '@/lib/catalog';
import { heroes as heroesApi, items as itemsApi } from '@/routes/api';
import { show as heroShow } from '@/routes/heroes';
import { show as itemShow } from '@/routes/items';
import type { HeroRow, ItemRow } from '@/types/catalog';

const LIMIT = 6;

const page = usePage();
const { t } = useI18n();

const query = ref('');
const heroes = ref<HeroRow[]>([]);
const items = ref<ItemRow[]>([]);
let loaded = false;

// The lists belong to one map version.
watch(
    () => page.props.gameVersion,
    () => {
        loaded = false;
        heroes.value = [];
        items.value = [];

        if (query.value) {
            void load();
        }
    },
);

async function load() {
    if (loaded) {
        return;
    }

    loaded = true;

    try {
        const [heroList, itemList] = await Promise.all(
            [heroesApi.url(), itemsApi.url()].map(async (url) => {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    throw new Error(`${response.status}`);
                }

                return (await response.json()).data;
            }),
        );
        heroes.value = heroList;
        items.value = itemList;
    } catch {
        loaded = false;
    }
}

const results = computed(() => {
    if (!query.value.trim()) {
        return [];
    }

    return [
        ...heroes.value
            .filter((hero) => matchesName(query.value, hero.name, hero.aliases))
            .slice(0, LIMIT)
            .map((hero) => ({
                key: `h-${hero.code}`,
                name: hero.name,
                kind: 'nav.heroes',
                href: heroShow.url(hero.code),
            })),
        ...items.value
            .filter((item) => matchesName(query.value, item.name, item.aliases))
            .slice(0, LIMIT)
            .map((item) => ({
                key: `i-${item.code}`,
                name: item.name,
                kind: 'nav.items',
                href: itemShow.url(item.code),
            })),
    ];
});
</script>

<template>
    <div class="relative">
        <Input
            v-model="query"
            type="search"
            :placeholder="t('home.search')"
            :aria-label="t('home.search')"
            @focus="load"
            @input="load"
        />
        <ul
            v-if="results.length"
            class="absolute z-20 mt-1 max-h-80 w-full overflow-y-auto rounded-md border bg-card shadow-lg"
        >
            <li v-for="result in results" :key="result.key">
                <Link
                    :href="result.href"
                    class="flex justify-between gap-2 px-3 py-2 text-sm hover:bg-secondary"
                >
                    <span>{{ result.name }}</span>
                    <span class="text-muted-foreground">
                        {{ t(result.kind) }}
                    </span>
                </Link>
            </li>
        </ul>
    </div>
</template>
