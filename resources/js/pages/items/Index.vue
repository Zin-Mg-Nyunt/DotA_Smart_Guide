<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ItemSlot from '@/components/game/ItemSlot.vue';
import NoResults from '@/components/game/NoResults.vue';
import TrText from '@/components/game/TrText.vue';
import { Input } from '@/components/ui/input';
import { filterItems } from '@/lib/catalog';
import type { ItemFilters } from '@/lib/catalog';
import { show } from '@/routes/items';
import type { ItemRow, ShopRef } from '@/types/catalog';

const props = defineProps<{
    items: ItemRow[];
    shops: ShopRef[];
    categories: string[];
}>();

const { t } = useI18n();

const filters = reactive<ItemFilters>({
    query: '',
    categories: [],
    shop: null,
    minCost: null,
    maxCost: null,
});
const grouped = ref(true);
/** Below lg the filters are folded away so the list is visible first. */
const filtersOpen = ref(false);

/** Number inputs give '' when cleared. */
const number = (value: string | number): number | null =>
    value === '' ? null : Number(value);

const shown = computed(() => filterItems(props.items, filters));

const groups = computed(() =>
    grouped.value
        ? [
              {
                  key: 'basic',
                  items: shown.value.filter((item) => !item.isUpgrade),
              },
              {
                  key: 'upgrade',
                  items: shown.value.filter((item) => item.isUpgrade),
              },
          ].filter((group) => group.items.length)
        : [{ key: 'all', items: shown.value }],
);
</script>

<template>
    <div class="space-y-4">
        <Head :title="t('sections.items')" />

        <div>
            <h1 class="text-2xl font-bold">{{ t('sections.items') }}</h1>
            <p class="text-sm text-muted-foreground">
                {{ t('catalog.itemCount', { count: shown.length }) }}
            </p>
        </div>

        <div class="grid gap-4 lg:grid-cols-[15rem_1fr]">
            <button
                type="button"
                class="rounded-lg border bg-card p-2 text-sm font-bold lg:hidden"
                :aria-expanded="filtersOpen"
                aria-controls="item-filters"
                @click="filtersOpen = !filtersOpen"
            >
                {{ t('catalog.filters') }}
            </button>

            <aside
                id="item-filters"
                class="space-y-4 self-start rounded-lg border bg-card p-3 lg:block"
                :class="{ hidden: !filtersOpen }"
            >
                <fieldset class="space-y-1">
                    <legend class="mb-1 text-sm font-bold">
                        {{ t('catalog.category') }}
                    </legend>
                    <label
                        v-for="category in categories"
                        :key="category"
                        class="flex items-center gap-2 text-sm"
                    >
                        <input
                            v-model="filters.categories"
                            type="checkbox"
                            :value="category"
                            class="accent-primary"
                        />
                        {{ t(`catalog.categories.${category}`) }}
                    </label>
                </fieldset>

                <fieldset>
                    <legend class="mb-1 text-sm font-bold">
                        {{ t('catalog.price') }}
                    </legend>
                    <div class="flex items-center gap-2">
                        <Input
                            type="number"
                            min="0"
                            :aria-label="t('catalog.minPrice')"
                            :placeholder="t('catalog.minPrice')"
                            :model-value="filters.minCost ?? ''"
                            @update:model-value="
                                filters.minCost = number($event)
                            "
                        />
                        <Input
                            type="number"
                            min="0"
                            :aria-label="t('catalog.maxPrice')"
                            :placeholder="t('catalog.maxPrice')"
                            :model-value="filters.maxCost ?? ''"
                            @update:model-value="
                                filters.maxCost = number($event)
                            "
                        />
                    </div>
                </fieldset>

                <label class="block text-sm font-bold">
                    {{ t('catalog.shop') }}
                    <select
                        v-model="filters.shop"
                        class="mt-1 w-full rounded-md border bg-background p-1.5 font-normal"
                    >
                        <option :value="null">
                            {{ t('catalog.allShops') }}
                        </option>
                        <option
                            v-for="shop in shops"
                            :key="shop.code"
                            :value="shop.code"
                        >
                            {{ shop.name }}
                        </option>
                    </select>
                </label>

                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="grouped"
                        type="checkbox"
                        class="accent-primary"
                    />
                    {{ t('catalog.groupRecipes') }}
                </label>
            </aside>

            <div class="space-y-4">
                <Input
                    v-model="filters.query"
                    type="search"
                    :placeholder="t('catalog.searchItem')"
                    :aria-label="t('catalog.searchItem')"
                />

                <p v-if="items.length === 0" class="text-muted-foreground">
                    {{ t('catalog.noData') }}
                </p>
                <NoResults v-else-if="shown.length === 0" />

                <section v-for="group in groups" :key="group.key">
                    <h2
                        v-if="group.key !== 'all'"
                        class="mb-2 font-heading text-lg font-bold text-primary"
                    >
                        {{ t(`catalog.groups.${group.key}`) }}
                    </h2>
                    <ul class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                        <li v-for="item in group.items" :key="item.code">
                            <Link
                                :href="show.url(item.code)"
                                class="flex h-full items-center gap-3 rounded-lg border bg-card p-2 transition-colors hover:border-primary/60"
                            >
                                <ItemSlot :name="item.name" :icon="item.icon" />
                                <span class="min-w-0">
                                    <span class="block font-bold">
                                        {{ item.name }}
                                        <span class="text-sm text-primary">
                                            {{ item.cost }}
                                        </span>
                                    </span>
                                    <TrText
                                        v-if="item.purpose"
                                        :field="item.purpose"
                                        class="block text-xs text-muted-foreground"
                                    />
                                </span>
                            </Link>
                        </li>
                    </ul>
                </section>
            </div>
        </div>
    </div>
</template>
