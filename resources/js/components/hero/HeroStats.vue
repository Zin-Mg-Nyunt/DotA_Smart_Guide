<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { HeroStatsData } from '@/types/catalog';

const props = defineProps<{ stats: HeroStatsData }>();

const { t } = useI18n();
const level = ref(1);

const current = computed(
    () =>
        props.stats.levels.find((row) => row.level === level.value) ??
        props.stats.levels[0],
);

const rows = computed(() => {
    const at = current.value;

    if (!at) {
        return [];
    }

    return [
        ['hp', at.hp],
        ['mana', at.mana],
        [
            'armor',
            at.armorReduction === null
                ? at.armor
                : `${at.armor} (${at.armorReduction}%)`,
        ],
        ['damage', `${at.damageMin}–${at.damageMax}`],
        ['attacksPerSecond', at.attacksPerSecond],
        ['hpRegen', at.hpRegen],
        ['manaRegen', at.manaRegen],
    ] as const;
});

const attributes = computed(() => [
    ['STR', current.value?.str, props.stats.growth.STR],
    ['AGI', current.value?.agi, props.stats.growth.AGI],
    ['INT', current.value?.int, props.stats.growth.INT],
]);
</script>

<template>
    <p v-if="!current" class="text-muted-foreground">
        {{ t('catalog.noData') }}
    </p>
    <section v-else class="space-y-4 rounded-lg border bg-card p-4">
        <label class="block text-sm font-bold">
            {{ t('stats.level') }}: {{ level }}
            <input
                v-model.number="level"
                type="range"
                min="1"
                :max="stats.levels.length"
                class="mt-1 w-full accent-primary"
            />
        </label>

        <dl class="grid grid-cols-3 gap-2 text-center">
            <div
                v-for="[name, value, growth] in attributes"
                :key="name!"
                class="rounded-md border p-2"
                :class="{ 'border-primary': name === stats.primary }"
            >
                <dt class="text-xs font-bold">{{ name }}</dt>
                <dd class="text-lg font-bold">{{ value }}</dd>
                <dd class="text-xs text-muted-foreground">+{{ growth }}</dd>
            </div>
        </dl>

        <table class="w-full text-sm">
            <tbody>
                <tr v-for="[name, value] in rows" :key="name" class="border-t">
                    <th class="py-1.5 text-left font-normal">
                        {{ t(`stats.${name}`) }}
                    </th>
                    <td class="py-1.5 text-right font-bold">{{ value }}</td>
                </tr>
            </tbody>
        </table>
    </section>
</template>
