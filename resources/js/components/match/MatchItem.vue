<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import FeedbackFlag from '@/components/feedback/FeedbackFlag.vue';
import ConfidenceBadge from '@/components/game/ConfidenceBadge.vue';
import ItemSlot from '@/components/game/ItemSlot.vue';
import StatusBadge from '@/components/game/StatusBadge.vue';
import TrText from '@/components/game/TrText.vue';
import { show } from '@/routes/items';
import type { FeedbackContext } from '@/composables/useFeedback';
import type { MatchItemData } from '@/types/match';

defineProps<{ item: MatchItemData; context: FeedbackContext }>();

const emit = defineEmits<{ recipe: [code: string] }>();

const { t, te } = useI18n();

const source = (code: string) =>
    te(`build.source.${code}`) ? t(`build.source.${code}`) : code;
</script>

<template>
    <li
        class="flex gap-2 rounded-md border p-2"
        :class="item.changed ? 'border-primary bg-secondary' : ''"
    >
        <ItemSlot :name="item.name" :icon="item.icon" />
        <div class="min-w-0 flex-1 space-y-1 text-sm">
            <p class="font-bold">
                <Link
                    v-if="item.listed"
                    :href="show.url(item.code)"
                    class="hover:text-primary"
                >
                    {{ item.name }}
                </Link>
                <span v-else>{{ item.name }}</span>
                <span v-if="item.cost !== null" class="ml-1 text-primary">
                    {{ item.cost }}
                </span>
            </p>
            <p v-if="item.changed" class="flex flex-wrap items-center gap-1">
                <span class="text-xs font-bold text-primary">
                    {{ t('match.changed') }}
                </span>
                <span
                    v-for="threat in item.threats"
                    :key="threat"
                    class="rounded-full border px-2 text-[0.65rem]"
                >
                    {{ t(`threat.${threat}`) }}
                </span>
                <ConfidenceBadge
                    v-if="item.confidence"
                    :level="item.confidence"
                />
            </p>
            <TrText
                v-if="item.reason"
                :field="item.reason"
                class="block text-xs text-muted-foreground"
            />
            <p class="flex flex-wrap items-center gap-1 text-xs">
                <span class="text-muted-foreground">
                    {{ source(item.source) }}
                </span>
                <StatusBadge v-if="item.status" :status="item.status" />
                <span v-if="item.movedFrom" class="text-muted-foreground">
                    · {{ t('match.movedFrom', { phase: item.movedFrom }) }}
                </span>
                <span v-if="item.overflow" class="text-muted-foreground">
                    · {{ t('match.extra') }}
                </span>
                <span v-if="item.refilled" class="text-muted-foreground">
                    · {{ t('match.refilled') }}
                </span>
                <button
                    type="button"
                    class="ml-auto underline hover:text-primary"
                    @click="emit('recipe', item.code)"
                >
                    {{ t('match.recipe') }}
                </button>
            </p>
        </div>
        <FeedbackFlag
            type="match_item"
            :code="item.code"
            :name="item.name"
            :icon="item.icon"
            :context="context"
        />
    </li>
</template>
