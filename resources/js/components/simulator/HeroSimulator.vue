<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { useMediaQuery } from '@vueuse/core';
import { Grid2x2Plus } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import SimulatorPanel from '@/components/simulator/SimulatorPanel.vue';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { useSimulator } from '@/composables/useSimulator';
import type { SimConstants, SimHero, SimItem } from '@/lib/simulator';
import type { HeroHeader } from '@/types/catalog';

const props = defineProps<{
    hero: SimHero;
    constants: SimConstants;
    items: SimItem[] | undefined;
    header: HeroHeader;
}>();

const { t } = useI18n();

// One state for both layouts: a side panel, or a bottom sheet below lg.
const simulator = useSimulator(
    () => props.hero,
    () => props.constants,
);
const isWide = useMediaQuery('(min-width: 1024px)');
const open = ref(false);

let loading = false;

const loadItems = () => {
    if (loading) {
        return;
    }

    loading = true;
    router.reload({
        only: ['simulatorItems'],
        onFinish: () => (loading = false),
    });
};
</script>

<template>
    <aside v-if="isWide" class="self-start rounded-lg border bg-card p-4">
        <SimulatorPanel
            :simulator="simulator"
            :items="items"
            :header="header"
            :max-level="constants.maxLevel"
            @need-items="loadItems"
        />
    </aside>

    <template v-else>
        <button
            type="button"
            class="fixed right-4 bottom-20 z-20 flex items-center gap-2 rounded-full bg-primary px-4 py-3 font-bold text-primary-foreground shadow-lg"
            @click="open = true"
        >
            <Grid2x2Plus class="size-5" />
            {{ t('sim.open') }}
        </button>
        <Sheet v-model:open="open">
            <SheetContent
                side="bottom"
                class="max-h-[85dvh] overflow-y-auto rounded-t-xl p-4"
            >
                <SheetTitle class="sr-only">{{ t('sim.title') }}</SheetTitle>
                <SheetDescription class="sr-only">
                    {{ t('sim.description') }}
                </SheetDescription>
                <!-- Leaves room for the sheet's close button. -->
                <div class="pt-6">
                    <SimulatorPanel
                        :simulator="simulator"
                        :items="items"
                        :header="header"
                        :max-level="constants.maxLevel"
                        @need-items="loadItems"
                    />
                </div>
            </SheetContent>
        </Sheet>
    </template>
</template>
