<script setup lang="ts">
import { Plus } from '@lucide/vue';
import type { HTMLAttributes } from 'vue';
import { useI18n } from 'vue-i18n';
import { cn } from '@/lib/utils';

const props = defineProps<{
    class?: HTMLAttributes['class'];
    /** Omit for an empty slot. */
    name?: string;
    abbreviation?: string;
    icon?: string | null;
}>();

const { t } = useI18n();
</script>

<template>
    <span
        :class="
            cn(
                'flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-background text-xs font-bold',
                name ? 'border-primary/60' : 'border-dashed',
                props.class,
            )
        "
        :title="name ?? t('common.emptySlot')"
    >
        <img
            v-if="icon"
            :src="icon"
            :alt="name"
            loading="lazy"
            class="size-full object-cover"
        />
        <template v-else-if="name">
            {{ abbreviation ?? name.slice(0, 2).toUpperCase() }}
        </template>
        <Plus v-else class="size-4 text-muted-foreground" />
    </span>
</template>
