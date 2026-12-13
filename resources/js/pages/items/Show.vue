<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import DerivedNote from '@/components/game/DerivedNote.vue';
import HeroPortrait from '@/components/game/HeroPortrait.vue';
import ItemSlot from '@/components/game/ItemSlot.vue';
import StatusBadge from '@/components/game/StatusBadge.vue';
import TrText from '@/components/game/TrText.vue';
import FeedbackFlag from '@/components/feedback/FeedbackFlag.vue';
import RecipeNode from '@/components/item/RecipeNode.vue';
import { show as heroShow } from '@/routes/heroes';
import { index, show } from '@/routes/items';
import type { ItemDetail } from '@/types/catalog';

defineProps<{ item: ItemDetail }>();

const { t, te } = useI18n();

const statName = (stat: string) =>
    te(`stats.bonus.${stat}`) ? t(`stats.bonus.${stat}`) : stat;

/** Fractions such as ATTACK_SPEED 0.3 are percentages. */
const statValue = (value: number) =>
    Math.abs(value) < 1 ? `+${Math.round(value * 100)}%` : `+${value}`;
</script>

<template>
    <div class="space-y-4">
        <Head :title="item.name" />

        <nav class="text-sm text-muted-foreground">
            <Link :href="index()" class="text-primary hover:underline">
                {{ t('sections.items') }}
            </Link>
            / {{ item.name }}
        </nav>

        <header class="flex flex-wrap gap-4 rounded-lg border bg-card p-4">
            <ItemSlot :name="item.name" :icon="item.icon" class="size-16" />
            <div class="min-w-0 flex-1">
                <h1 class="font-heading text-2xl font-bold">
                    {{ item.name }}
                    <span class="text-base text-primary">
                        {{ t('catalog.gold', { cost: item.cost ?? '—' }) }}
                    </span>
                </h1>
                <p class="mt-1 flex flex-wrap items-center gap-3 text-sm">
                    <StatusBadge v-if="item.status" :status="item.status" />
                    <span v-for="bonus in item.bonuses" :key="bonus.stat">
                        {{ statValue(bonus.value) }} {{ statName(bonus.stat) }}
                    </span>
                </p>
            </div>
            <FeedbackFlag
                type="item"
                :code="item.code"
                :name="item.name"
                :icon="item.icon"
            />
        </header>

        <p
            v-if="item.conflicted"
            class="flex gap-2 rounded-md border border-status-conflicted p-3 text-sm text-status-conflicted"
        >
            <TriangleAlert class="size-5 shrink-0" />
            {{ t('catalog.conflictedItem') }}
        </p>

        <div class="grid gap-4 lg:grid-cols-[1fr_22rem]">
            <div class="space-y-4">
                <section
                    v-if="item.purposes.length"
                    class="rounded-lg border bg-card p-4"
                >
                    <h2 class="mb-2 font-bold text-primary">
                        {{ t('item.purpose') }}
                    </h2>
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        <li v-for="(entry, i) in item.purposes" :key="i">
                            <TrText :field="entry" />
                        </li>
                    </ul>
                    <p v-if="item.timing" class="mt-2 text-sm">
                        <TrText :field="item.timing" />
                    </p>
                </section>

                <section class="rounded-lg border bg-card p-4">
                    <h2 class="mb-2 font-bold text-primary">
                        {{ t('item.effects') }}
                    </h2>
                    <ul class="space-y-2 text-sm">
                        <li
                            v-for="(entry, i) in item.effects"
                            :key="i"
                            class="rounded-md border p-2"
                        >
                            <TrText :field="entry" />
                        </li>
                        <li
                            v-for="active in item.actives"
                            :key="active.name ?? ''"
                            class="rounded-md border p-2"
                        >
                            <b>{{ active.name }}</b>
                            <span v-if="active.cooldown">
                                · {{ t('item.cooldown') }}
                                {{ active.cooldown }}s
                            </span>
                            <span v-if="active.duration">
                                · {{ t('item.duration') }}
                                {{ active.duration }}s
                            </span>
                        </li>
                        <li
                            v-for="rule in item.rules"
                            :key="rule"
                            class="rounded-md border p-2"
                        >
                            <TrText :field="{ en: rule }" />
                        </li>
                    </ul>
                    <details v-if="item.tooltip" class="mt-3 text-sm">
                        <summary class="cursor-pointer">
                            {{ t('item.tooltip') }}
                        </summary>
                        <p
                            class="mt-2 whitespace-pre-line text-muted-foreground"
                        >
                            {{ item.tooltip }}
                        </p>
                    </details>
                </section>

                <section
                    v-if="item.goodAgainst.length"
                    class="rounded-lg border bg-card p-4"
                >
                    <h2 class="mb-2 font-bold text-primary">
                        {{ t('item.goodAgainst') }}
                    </h2>
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        <li v-for="(entry, i) in item.goodAgainst" :key="i">
                            <TrText :field="entry" />
                        </li>
                    </ul>
                </section>

                <section
                    v-if="item.heroes.length"
                    class="rounded-lg border bg-card p-4"
                >
                    <h2 class="mb-2 font-bold text-primary">
                        {{ t('item.heroes') }}
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        <Link
                            v-for="hero in item.heroes"
                            :key="hero.code"
                            :href="heroShow.url(hero.code)"
                            class="flex items-center gap-2 rounded-full border py-1 pr-3 pl-1 text-sm hover:border-primary/60"
                        >
                            <HeroPortrait
                                :name="hero.name"
                                :icon="hero.icon"
                                class="size-7 text-[0.6rem]"
                            />
                            {{ hero.name }}
                        </Link>
                    </div>
                </section>

                <DerivedNote />
            </div>

            <aside class="space-y-4">
                <section class="rounded-lg border bg-card p-4">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="font-heading font-bold text-primary">
                            {{ t('item.recipeTree') }}
                        </h2>
                        <FeedbackFlag
                            type="recipe"
                            :code="item.code"
                            :name="item.name"
                            :icon="item.icon"
                        />
                    </div>
                    <RecipeNode :node="item.recipeTree" root />
                    <p
                        v-if="!item.recipeTree.recipes.length"
                        class="mt-2 text-sm text-muted-foreground"
                    >
                        {{ t('item.basicItem') }}
                    </p>
                </section>

                <section class="rounded-lg border bg-card p-4">
                    <h2 class="mb-2 font-bold">{{ t('item.buildsInto') }}</h2>
                    <p
                        v-if="!item.buildsInto.length"
                        class="text-sm text-muted-foreground"
                    >
                        {{ t('item.nothing') }}
                    </p>
                    <ul v-else class="space-y-1">
                        <li
                            v-for="result in item.buildsInto"
                            :key="result.code"
                        >
                            <Link
                                :href="show.url(result.code)"
                                class="flex items-center gap-2 text-sm hover:text-primary"
                            >
                                <ItemSlot
                                    :name="result.name"
                                    :icon="result.icon"
                                    class="size-8"
                                />
                                {{ result.name }}
                                <span class="text-primary">
                                    {{ result.cost }}
                                </span>
                            </Link>
                        </li>
                    </ul>
                </section>
            </aside>
        </div>
    </div>
</template>
