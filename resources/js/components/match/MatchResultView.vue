<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import DerivedNote from '@/components/game/DerivedNote.vue';
import HeroPortrait from '@/components/game/HeroPortrait.vue';
import StatusBadge from '@/components/game/StatusBadge.vue';
import TrText from '@/components/game/TrText.vue';
import RecipeNode from '@/components/item/RecipeNode.vue';
import FeedbackFlag from '@/components/feedback/FeedbackFlag.vue';
import MatchItem from '@/components/match/MatchItem.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import type { RecipeNodeData } from '@/types/catalog';
import type { Lineup, MatchResult, Phase } from '@/types/match';

const props = defineProps<{
    result: MatchResult;
    /** The lineup the result belongs to. */
    lineup: Lineup;
    /** Recipe trees by item code; loaded on first use. */
    recipes?: Record<string, RecipeNodeData>;
}>();

const { t } = useI18n();

const phases: Phase[] = ['START', 'EARLY', 'CORE', 'LATE'];

const open = ref(false);
const selected = ref<string | null>(null);

const context = computed(() => ({
    lineup: {
        me: props.lineup.me!,
        allies: props.lineup.allies,
        enemies: props.lineup.enemies,
    },
}));

const tree = computed(() =>
    selected.value ? props.recipes?.[selected.value] : undefined,
);

const showRecipe = (code: string) => {
    selected.value = code;
    open.value = true;

    if (!props.recipes) {
        router.reload({ only: ['recipes'] });
    }
};
</script>

<template>
    <div class="space-y-4">
        <section class="rounded-lg border bg-card p-4">
            <h2 class="mb-2 font-heading font-bold text-primary">
                {{ t('match.threats') }}
            </h2>
            <p
                v-if="!result.threats.length"
                class="text-sm text-muted-foreground"
            >
                {{ t('match.noThreats') }}
            </p>
            <ul v-else class="grid gap-2 md:grid-cols-2">
                <li
                    v-for="threat in result.threats"
                    :key="threat.threat"
                    class="rounded-md border p-2"
                >
                    <div class="flex items-start justify-between gap-2">
                        <p class="flex flex-wrap items-center gap-2 font-bold">
                            {{ t(`threat.${threat.threat}`) }}
                            <StatusBadge
                                v-if="threat.status"
                                :status="threat.status"
                            />
                        </p>
                        <FeedbackFlag
                            type="match_threat"
                            :code="threat.threat"
                            :name="t(`threat.${threat.threat}`)"
                            :context="context"
                        />
                    </div>
                    <ul class="mt-1 flex flex-wrap gap-2">
                        <li
                            v-for="enemy in threat.enemies"
                            :key="enemy.code"
                            class="flex items-center gap-1 text-xs"
                            :title="enemy.detail"
                        >
                            <HeroPortrait
                                :name="enemy.name"
                                :icon="enemy.icon"
                                tone="scourge"
                                class="size-7 text-[0.6rem]"
                            />
                            {{ enemy.name }}
                        </li>
                    </ul>
                </li>
            </ul>
        </section>

        <section
            v-if="result.teamNotes.length"
            class="rounded-lg border bg-card p-4"
        >
            <h2 class="mb-2 font-heading font-bold text-primary">
                {{ t('match.teamNotes') }}
            </h2>
            <ul class="list-disc space-y-1 pl-5 text-sm">
                <li v-for="(note, i) in result.teamNotes" :key="i">
                    <TrText :field="note" />
                </li>
            </ul>
        </section>

        <section
            v-for="phase in phases"
            :key="phase"
            class="rounded-lg border bg-card p-4"
        >
            <h2 class="mb-3 font-heading font-bold text-primary">
                {{ phase }}
                <span class="font-sans text-xs text-muted-foreground">
                    {{ t(`build.phase.${phase}`) }}
                </span>
            </h2>
            <ul class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                <MatchItem
                    v-for="(item, i) in result.build[phase]"
                    :key="`${item.code}-${i}`"
                    :item="item"
                    :context="context"
                    @recipe="showRecipe"
                />
            </ul>
        </section>

        <section
            v-if="result.dropped.length"
            class="rounded-lg border bg-card p-4"
        >
            <h2 class="mb-2 font-heading font-bold text-primary">
                {{ t('match.dropped') }}
            </h2>
            <ul class="space-y-1 text-sm text-muted-foreground">
                <li v-for="(drop, i) in result.dropped" :key="i">
                    {{
                        t('match.droppedLine', {
                            item: drop.item.name,
                            phase: drop.from,
                            by: drop.replacedBy,
                        })
                    }}
                </li>
            </ul>
        </section>

        <DerivedNote />

        <Dialog v-model:open="open">
            <DialogContent class="max-h-[85vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{{ t('match.recipe') }}</DialogTitle>
                    <DialogDescription class="sr-only">
                        {{ tree?.item.name }}
                    </DialogDescription>
                </DialogHeader>
                <Spinner v-if="!tree" class="mx-auto" />
                <template v-else>
                    <RecipeNode :node="tree" root />
                    <p
                        v-if="!tree.recipes.length"
                        class="text-sm text-muted-foreground"
                    >
                        {{ t('match.noRecipe') }}
                    </p>
                </template>
            </DialogContent>
        </Dialog>
    </div>
</template>
