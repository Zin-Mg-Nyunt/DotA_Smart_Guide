import { computed, ref, toValue } from 'vue';
import type { MaybeRefOrGetter } from 'vue';
import { clampLevel, simulate, SLOTS } from '@/lib/simulator';
import type { SimConstants, SimHero, SimItem } from '@/lib/simulator';

/**
 * State of the six-slot simulator for one hero: level and slots. All maths
 * is in lib/simulator.ts.
 */
export function useSimulator(
    hero: MaybeRefOrGetter<SimHero>,
    constants: MaybeRefOrGetter<SimConstants>,
) {
    const levelValue = ref(1);
    const slots = ref<(SimItem | null)[]>(Array(SLOTS).fill(null));

    const level = computed({
        get: () => levelValue.value,
        set: (value: number) => {
            levelValue.value = clampLevel(value, toValue(constants));
        },
    });

    const items = computed(() =>
        slots.value.filter((item): item is SimItem => item !== null),
    );
    const isFull = computed(() => items.value.length >= SLOTS);

    /** Puts the item in the first empty slot; false when all six are used. */
    function add(item: SimItem): boolean {
        const index = slots.value.indexOf(null);

        if (index === -1) {
            return false;
        }

        slots.value[index] = item;

        return true;
    }

    function remove(index: number): void {
        if (index >= 0 && index < SLOTS) {
            slots.value[index] = null;
        }
    }

    function clear(): void {
        slots.value = Array(SLOTS).fill(null);
    }

    const result = computed(() =>
        simulate(toValue(hero), toValue(constants), level.value, items.value),
    );

    return { level, slots, items, isFull, add, remove, clear, result };
}
