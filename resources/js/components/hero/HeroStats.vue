<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AttributeIcon from '@/components/game/AttributeIcon.vue';
import DerivedNote from '@/components/game/DerivedNote.vue';
import { heroStats } from '@/lib/simulator';
import type { SimConstants, SimHero } from '@/lib/simulator';
import { statRows } from '@/lib/statRows';

const props = defineProps<{ hero: SimHero; constants: SimConstants }>();

const { t } = useI18n();
const level = ref(1);

const current = computed(() =>
    heroStats(props.hero, props.constants, level.value),
);
const rows = computed(() => statRows(current.value));

const attributes = computed(() =>
    (['STR', 'AGI', 'INT'] as const).map((name) => ({
        name,
        value: current.value[name.toLowerCase() as 'str' | 'agi' | 'int'],
        gain: props.hero.attributes[name].gain,
    })),
);
</script>

<template>
    <section class="space-y-4 rounded-lg border bg-card p-4">
        <label class="block text-sm font-bold">
            {{ t('stats.level') }}: {{ level }}
            <input
                v-model.number="level"
                type="range"
                min="1"
                :max="constants.maxLevel"
                class="mt-1 w-full accent-primary"
            />
        </label>

        <dl class="grid grid-cols-3 gap-2 text-center">
            <div
                v-for="attribute in attributes"
                :key="attribute.name"
                class="rounded-md border p-2"
                :class="{ 'border-primary': attribute.name === hero.primary }"
            >
                <dt class="flex justify-center text-xs font-bold">
                    <AttributeIcon :attribute="attribute.name" class="size-6" />
                </dt>
                <dd class="text-lg font-bold">{{ attribute.value }}</dd>
                <dd class="text-xs text-muted-foreground">
                    +{{ attribute.gain }}
                </dd>
            </div>
        </dl>

        <table class="w-full text-sm">
            <tbody>
                <tr v-for="row in rows" :key="row.key" class="border-t">
                    <th class="py-1.5 text-left font-normal">
                        {{ t(`stats.${row.key}`) }}
                    </th>
                    <td class="py-1.5 text-right font-bold">{{ row.value }}</td>
                </tr>
            </tbody>
        </table>

        <p class="text-xs text-muted-foreground">
            {{ t('sim.excluded') }}
            <span v-if="hero.armor === null || hero.mana === null">
                {{ t('sim.assumedZero') }}
            </span>
        </p>
        <DerivedNote />
    </section>
</template>
