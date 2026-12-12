<script setup lang="ts">
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        name: string;
        class?: HTMLAttributes['class'];
        /** Letters shown when there is no icon. */
        abbreviation?: string;
        icon?: string | null;
        tone?: 'str' | 'agi' | 'int' | 'sentinel' | 'scourge';
    }>(),
    {
        abbreviation: undefined,
        class: undefined,
        icon: null,
        tone: 'sentinel',
    },
);

const tones = {
    str: 'border-str text-str',
    agi: 'border-agi text-agi',
    int: 'border-int text-int',
    sentinel: 'border-sentinel text-sentinel',
    scourge: 'border-scourge text-scourge-text',
};

const letters = computed(
    () => props.abbreviation ?? props.name.slice(0, 2).toUpperCase(),
);
</script>

<template>
    <span
        :class="
            cn(
                'flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-md border-2 bg-secondary font-heading font-bold',
                tones[tone],
                props.class,
            )
        "
        :title="name"
    >
        <img
            v-if="icon"
            :src="icon"
            :alt="name"
            loading="lazy"
            class="size-full object-cover"
        />
        <template v-else>{{ letters }}</template>
    </span>
</template>
