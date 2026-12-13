<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import HeroPortrait from '@/components/game/HeroPortrait.vue';
import type { HeroRow } from '@/types/catalog';

defineProps<{
    hero: HeroRow | undefined;
    label: string;
    tone?: 'sentinel' | 'scourge';
    removable?: boolean;
}>();

const emit = defineEmits<{ open: []; remove: [] }>();

const { t } = useI18n();
</script>

<template>
    <div class="relative w-20 text-center">
        <button
            type="button"
            class="flex w-full flex-col items-center gap-1"
            :aria-label="hero ? `${label}: ${hero.name}` : label"
            @click="emit('open')"
        >
            <HeroPortrait
                v-if="hero"
                :name="hero.name"
                :icon="hero.icon"
                :tone="tone"
            />
            <span
                v-else
                class="flex size-16 items-center justify-center rounded-md border-2 border-dashed text-muted-foreground"
            >
                <Plus class="size-5" />
            </span>
            <span class="w-full truncate text-xs">
                {{ hero ? hero.name : label }}
            </span>
        </button>
        <button
            v-if="hero && removable"
            type="button"
            class="absolute -top-2 right-0 rounded-full border bg-card p-0.5"
            :aria-label="t('match.remove', { name: hero.name })"
            @click="emit('remove')"
        >
            <X class="size-3" />
        </button>
    </div>
</template>
