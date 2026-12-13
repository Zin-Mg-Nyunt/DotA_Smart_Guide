<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeftRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import DerivedNote from '@/components/game/DerivedNote.vue';
import HeroPicker from '@/components/game/HeroPicker.vue';
import HeroSlot from '@/components/game/HeroSlot.vue';
import TrText from '@/components/game/TrText.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { show as compare } from '@/routes/compare';
import { show as heroPage } from '@/routes/heroes';
import type { HeroRow } from '@/types/catalog';
import type { CompareResult } from '@/types/match';

const props = defineProps<{
    heroes: HeroRow[];
    selection: { a: string | null; b: string | null };
    invalidSelection: boolean;
    result: CompareResult | null;
}>();

const { t, te, locale } = useI18n();

const byCode = computed(
    () => new Map(props.heroes.map((hero) => [hero.code, hero])),
);

const pickerOpen = ref(false);
const side = ref<'a' | 'b'>('a');

const openPicker = (which: 'a' | 'b') => {
    side.value = which;
    pickerOpen.value = true;
};

const visit = (a: string | null, b: string | null) => {
    const query: Record<string, string> = {};

    if (a) {
        query.a = a;
    }

    if (b) {
        query.b = b;
    }

    router.get(compare.url(), query, { preserveScroll: true });
};

const pick = (code: string) => {
    const next = { ...props.selection, [side.value]: code };
    visit(next.a, next.b);
};

const label = computed(() => {
    if (!props.result) {
        return '';
    }

    if (locale.value === 'my' && props.result.labelMy) {
        return props.result.labelMy;
    }

    const key = `matchup.label.${props.result.label}`;

    return te(key) ? t(key) : props.result.label;
});

const sides = ['a', 'b'] as const;
</script>

<template>
    <div class="space-y-4">
        <Head :title="t('sections.compare')" />

        <div>
            <h1 class="text-2xl font-bold">{{ t('sections.compare') }}</h1>
            <p class="text-sm text-muted-foreground">
                {{ t('compare.intro') }}
            </p>
        </div>

        <p v-if="!heroes.length" class="text-muted-foreground">
            {{ t('catalog.noData') }}
        </p>

        <div
            v-else
            class="flex flex-wrap items-center justify-center gap-4 rounded-lg border bg-card p-4"
        >
            <HeroSlot
                :hero="selection.a ? byCode.get(selection.a) : undefined"
                :label="t('compare.heroA')"
                @open="openPicker('a')"
            />
            <Button
                variant="outline"
                size="icon"
                :disabled="!selection.a && !selection.b"
                :aria-label="t('compare.swap')"
                @click="visit(selection.b, selection.a)"
            >
                <ArrowLeftRight />
            </Button>
            <HeroSlot
                :hero="selection.b ? byCode.get(selection.b) : undefined"
                :label="t('compare.heroB')"
                tone="scourge"
                @open="openPicker('b')"
            />
        </div>

        <HeroPicker
            v-model:open="pickerOpen"
            :heroes="heroes"
            :taken="
                [side === 'a' ? selection.b : selection.a].filter(
                    (code): code is string => code !== null,
                )
            "
            :title="t(side === 'a' ? 'compare.heroA' : 'compare.heroB')"
            @pick="pick"
        />

        <Alert v-if="invalidSelection" variant="destructive">
            <AlertDescription>{{ t('compare.invalid') }}</AlertDescription>
        </Alert>

        <template v-if="result">
            <section class="rounded-lg border bg-card p-4 text-center">
                <p class="text-sm text-muted-foreground">
                    {{ result.a.name }} vs {{ result.b.name }}
                </p>
                <p
                    class="text-3xl font-bold"
                    :class="
                        result.score < 0 ? 'text-scourge-text' : 'text-sentinel'
                    "
                >
                    {{ result.score > 0 ? '+' : '' }}{{ result.score }}
                </p>
                <p class="font-bold">{{ result.a.name }}: {{ label }}</p>
                <p class="text-xs text-muted-foreground">
                    {{ t(`matchup.basis.${result.basis}`) }}
                </p>
                <p v-if="result.needsRecheck" class="text-xs text-primary">
                    {{ t('compare.recheck') }}
                </p>
            </section>

            <div class="grid gap-4 md:grid-cols-2">
                <section
                    v-for="which in sides"
                    :key="which"
                    class="rounded-lg border bg-card p-4"
                >
                    <h2 class="mb-2 font-bold text-primary">
                        <Link
                            :href="heroPage.url(result[which].code)"
                            class="hover:underline"
                        >
                            {{
                                t('compare.favours', {
                                    name: result[which].name,
                                })
                            }}
                        </Link>
                    </h2>
                    <p
                        v-if="!result.reasons[which].length"
                        class="text-sm text-muted-foreground"
                    >
                        {{ t('compare.noReasons') }}
                    </p>
                    <ul v-else class="list-disc space-y-1 pl-5 text-sm">
                        <li
                            v-for="(reason, i) in result.reasons[which]"
                            :key="i"
                        >
                            <TrText :field="reason" />
                        </li>
                    </ul>
                </section>
            </div>
            <DerivedNote />
        </template>
    </div>
</template>
