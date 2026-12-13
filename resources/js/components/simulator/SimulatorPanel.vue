<script setup lang="ts">
import { Plus, TriangleAlert, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import DerivedNote from '@/components/game/DerivedNote.vue';
import ItemSlot from '@/components/game/ItemSlot.vue';
import FeedbackFlag from '@/components/feedback/FeedbackFlag.vue';
import ItemPicker from '@/components/simulator/ItemPicker.vue';
import type { useSimulator } from '@/composables/useSimulator';
import type { BonusKey, SimItem, Warning } from '@/lib/simulator';
import { statRows } from '@/lib/statRows';
import type { HeroHeader } from '@/types/catalog';

const props = defineProps<{
    simulator: ReturnType<typeof useSimulator>;
    items: SimItem[] | undefined;
    maxLevel: number;
    header: HeroHeader;
}>();
const emit = defineEmits<{ needItems: [] }>();

const { t, te } = useI18n();

const picking = ref(false);

/** The composable's refs, unwrapped for the template. */
const level = computed({
    get: () => props.simulator.level.value,
    set: (value: number) => (props.simulator.level.value = value),
});
const slots = computed(() => props.simulator.slots.value);
const result = computed(() => props.simulator.result.value);
const count = computed(() => props.simulator.items.value.length);

const rows = computed(() => {
    const total = statRows(result.value.total);

    return statRows(result.value.base).map((base, i) => ({
        key: base.key,
        base: base.value,
        total: total[i].value,
        change: Math.sign(total[i].raw - base.raw),
    }));
});

const feedbackContext = computed(() => ({
    simulator: {
        level: level.value,
        items: props.simulator.items.value.map((item) => item.code),
    },
}));

const openPicker = () => {
    picking.value = true;

    if (!props.items) {
        emit('needItems');
    }
};

const pick = (item: SimItem) => {
    props.simulator.add(item);
    picking.value = false;
};

const statName = (stat: BonusKey) =>
    te(`stats.bonus.${stat}`) ? t(`stats.bonus.${stat}`) : stat;

const warningText = (warning: Warning) => {
    if (warning.code === 'attackSpeedCap') {
        return t('sim.warning.attackSpeedCap');
    }

    const items = warning.items.join(', ');

    return warning.code === 'boots'
        ? t('sim.warning.boots', { items })
        : t(`sim.warning.${warning.group}`, { items });
};

const abilityNotes = computed(() =>
    result.value.abilities.filter((ability) => ability.name),
);
</script>

<template>
    <div class="space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-heading text-lg font-bold text-primary">
                {{ t('sim.title') }}
            </h2>
            <span class="flex items-center gap-1">
                <button
                    v-if="count"
                    type="button"
                    class="rounded-md border px-2 py-1 text-xs"
                    @click="simulator.clear()"
                >
                    {{ t('sim.clear') }}
                </button>
                <FeedbackFlag
                    type="simulator"
                    :code="header.code"
                    :name="header.name"
                    :icon="header.icon"
                    :context="feedbackContext"
                />
            </span>
        </div>

        <label class="block text-sm">
            <span class="flex justify-between">
                <span>{{ t('stats.level') }}</span>
                <b>{{ level }}</b>
            </span>
            <input
                v-model.number="level"
                type="range"
                min="1"
                :max="maxLevel"
                class="w-full accent-primary"
            />
        </label>

        <ItemPicker
            v-if="picking"
            :items="items"
            @pick="pick"
            @close="picking = false"
        />

        <template v-else>
            <ul class="grid grid-cols-3 gap-2">
                <li v-for="(item, index) in slots" :key="index">
                    <button
                        v-if="item"
                        type="button"
                        class="relative flex h-full w-full flex-col items-center gap-1 rounded-md border border-primary/60 p-1"
                        :aria-label="t('sim.remove', { item: item.name })"
                        @click="simulator.remove(index)"
                    >
                        <X
                            class="absolute top-0.5 right-0.5 size-3.5 text-muted-foreground"
                        />
                        <ItemSlot
                            :name="item.name"
                            :icon="item.icon"
                            class="size-10"
                        />
                        <span class="line-clamp-2 text-center text-[0.65rem]">
                            {{ item.name }}
                        </span>
                    </button>
                    <button
                        v-else
                        type="button"
                        class="flex h-full min-h-20 w-full items-center justify-center rounded-md border border-dashed hover:border-primary/60"
                        :aria-label="t('sim.addItem')"
                        @click="openPicker"
                    >
                        <Plus class="size-5 text-muted-foreground" />
                    </button>
                </li>
            </ul>

            <p v-if="count" class="text-right text-xs text-muted-foreground">
                {{ t('sim.cost', { cost: result.cost }) }}
            </p>

            <table class="w-full text-sm">
                <thead>
                    <tr class="text-xs text-muted-foreground">
                        <th class="text-left font-normal">
                            {{ t('sim.stat') }}
                        </th>
                        <th class="text-right font-normal">
                            {{ t('sim.base') }}
                        </th>
                        <th class="text-right font-normal">
                            {{ t('sim.total') }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in rows" :key="row.key" class="border-t">
                        <th class="py-1.5 text-left font-normal">
                            {{ t(`stats.${row.key}`) }}
                        </th>
                        <td class="py-1.5 text-right text-muted-foreground">
                            {{ row.base }}
                        </td>
                        <td
                            class="py-1.5 pl-2 text-right font-bold"
                            :class="{
                                'text-sentinel': row.change > 0,
                                'text-scourge-text': row.change < 0,
                            }"
                        >
                            {{ row.total }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <section v-if="result.listed.length" class="space-y-1 text-xs">
                <h3 class="font-bold">{{ t('sim.notAdded') }}</h3>
                <p v-for="(entry, i) in result.listed" :key="i">
                    {{ entry.item }} · {{ statName(entry.stat) }}
                    {{ Math.round(entry.value * 100) }}%
                </p>
            </section>

            <section v-if="abilityNotes.length" class="space-y-1 text-xs">
                <h3 class="font-bold">{{ t('sim.abilities') }}</h3>
                <p
                    v-for="(ability, i) in abilityNotes"
                    :key="i"
                    class="rounded-md border p-2"
                >
                    <b>{{ ability.name }}</b> ({{ ability.item }})
                    <span v-if="ability.cooldown">
                        · {{ t('item.cooldown') }} {{ ability.cooldown }}s
                    </span>
                    <span v-if="ability.duration">
                        · {{ t('item.duration') }} {{ ability.duration }}s
                    </span>
                </p>
            </section>

            <section
                v-if="result.notSimulated.length"
                class="space-y-1 text-xs"
            >
                <h3 class="font-bold">{{ t('sim.notSimulated') }}</h3>
                <details
                    v-for="(item, i) in result.notSimulated"
                    :key="i"
                    class="rounded-md border p-2"
                >
                    <summary class="cursor-pointer">{{ item.name }}</summary>
                    <p
                        class="mt-1 whitespace-pre-line text-muted-foreground"
                        lang="en"
                    >
                        {{ item.tooltip }}
                    </p>
                </details>
            </section>

            <details v-if="result.rules.length" class="text-xs">
                <summary class="cursor-pointer font-bold">
                    {{ t('sim.rules') }}
                </summary>
                <ul class="mt-1 list-disc space-y-1 pl-4" lang="en">
                    <li v-for="(rule, i) in result.rules" :key="i">
                        {{ rule.item }}: {{ rule.text }}
                    </li>
                </ul>
            </details>

            <p
                v-for="(warning, i) in result.warnings"
                :key="i"
                role="alert"
                class="flex gap-2 rounded-md border border-primary/60 p-2 text-xs text-primary"
            >
                <TriangleAlert class="size-4 shrink-0" />
                {{ warningText(warning) }}
            </p>

            <p class="text-xs text-muted-foreground">
                {{ t('sim.excluded') }}
                <span v-if="result.assumed.armor || result.assumed.mana">
                    {{ t('sim.assumedZero') }}
                </span>
            </p>
            <DerivedNote />
        </template>
    </div>
</template>
