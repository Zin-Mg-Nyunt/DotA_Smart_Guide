<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';
import type { Attribute } from '@/types/catalog';

const props = defineProps<{
    attribute: Attribute;
    class?: HTMLAttributes['class'];
}>();

const page = usePage();

/** The icons are not in the repository: show the name when one is missing. */
const failed = ref(false);
watch(
    () => props.attribute,
    () => (failed.value = false),
);
</script>

<template>
    <img
        v-if="!failed"
        :src="page.props.attributeIcons[attribute]"
        :alt="attribute"
        :title="attribute"
        :class="cn('inline-block rounded-sm', props.class)"
        @error="failed = true"
    />
    <span v-else class="font-bold">{{ attribute }}</span>
</template>
