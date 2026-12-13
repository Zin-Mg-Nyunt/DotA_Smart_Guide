<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeftRight, Briefcase, Shield, Swords } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import SearchBox from '@/components/app/SearchBox.vue';
import HeroPortrait from '@/components/game/HeroPortrait.vue';
import ItemSlot from '@/components/game/ItemSlot.vue';
import { useNavigation } from '@/composables/useNavigation';

const { t } = useI18n();
const { entries } = useNavigation();

const cardIcons = {
    heroes: Shield,
    items: Briefcase,
    match: Swords,
    compare: ArrowLeftRight,
};

type Entry = { name: string; short: string; icon: string | null };

defineProps<{
    /** Fixed illustration of a Match mode result; not live data. */
    example: {
        sentinel: Entry[];
        scourge: Entry[];
        phases: { name: string; items: Entry[] }[];
    };
}>();

const key = (name: string) => name as keyof typeof cardIcons;
</script>

<template>
    <div class="space-y-10">
        <Head :title="t('home.title')" />

        <section class="grid items-center gap-8 lg:grid-cols-2">
            <div>
                <p
                    class="mb-3 text-sm font-bold tracking-widest text-primary uppercase"
                >
                    ◆ {{ t('home.eyebrow') }}
                </p>
                <h1 class="mb-4 text-3xl font-bold lg:text-4xl">
                    {{ t('home.headline') }}
                    <span class="font-heading">
                        {{ t('home.headlineAccent') }}
                    </span>
                </h1>
                <p class="text-muted-foreground">{{ t('home.intro') }}</p>
                <SearchBox class="mt-4" />
            </div>

            <figure class="rounded-lg border bg-card p-4">
                <figcaption class="mb-3 text-sm text-muted-foreground">
                    {{ t('home.exampleLabel') }}
                </figcaption>
                <div class="mb-3 flex flex-wrap justify-between gap-3">
                    <div class="flex gap-1">
                        <HeroPortrait
                            v-for="hero in example.sentinel"
                            :key="hero.short"
                            :name="hero.name"
                            :abbreviation="hero.short"
                            :icon="hero.icon"
                            class="size-9 text-xs"
                        />
                    </div>
                    <div class="flex gap-1">
                        <HeroPortrait
                            v-for="hero in example.scourge"
                            :key="hero.short"
                            :name="hero.name"
                            :abbreviation="hero.short"
                            :icon="hero.icon"
                            tone="scourge"
                            class="size-9 text-xs"
                        />
                    </div>
                </div>
                <dl class="space-y-2 border-t pt-3">
                    <div
                        v-for="phase in example.phases"
                        :key="phase.name"
                        class="flex items-center gap-3"
                    >
                        <dt
                            class="w-14 shrink-0 font-heading text-xs font-bold text-primary"
                        >
                            {{ phase.name }}
                        </dt>
                        <dd class="flex flex-wrap gap-1">
                            <ItemSlot
                                v-for="(item, index) in phase.items"
                                :key="index"
                                :name="item.name"
                                :abbreviation="item.short"
                                :icon="item.icon"
                                class="size-8 text-[0.65rem]"
                            />
                        </dd>
                    </div>
                </dl>
                <p class="mt-3 text-xs text-muted-foreground">
                    {{ t('home.exampleNote') }}
                </p>
            </figure>
        </section>

        <section>
            <h2 class="mb-4 text-xl font-bold text-primary">
                {{ t('home.question') }}
            </h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="entry in entries"
                    :key="entry.key"
                    :href="entry.href"
                    class="flex flex-col gap-2 rounded-lg border bg-card p-4 transition-colors hover:border-primary/60"
                >
                    <span class="flex items-start justify-between gap-2">
                        <span
                            class="flex size-9 items-center justify-center rounded-md border border-primary/60 text-primary"
                        >
                            <component
                                :is="cardIcons[key(entry.key)]"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </span>
                        <span
                            v-if="entry.locked"
                            class="rounded-full border border-primary/50 px-2 text-xs text-primary"
                        >
                            {{ t('home.needsAccount') }}
                        </span>
                    </span>
                    <span class="font-bold">{{ t(`nav.${entry.key}`) }}</span>
                    <span class="flex-1 text-sm text-muted-foreground">
                        {{ t(`home.${entry.key}`) }}
                    </span>
                    <span class="text-sm font-semibold text-primary">
                        {{ t('home.open') }} →
                    </span>
                </Link>
            </div>
        </section>

        <p class="rounded-md border p-4 text-sm text-muted-foreground">
            {{ t('home.disclaimer') }}
        </p>
    </div>
</template>
