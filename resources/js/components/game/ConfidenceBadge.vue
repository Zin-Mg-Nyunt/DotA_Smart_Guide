<script setup lang="ts">
import { useI18n } from 'vue-i18n';

defineProps<{
    level: 'HIGH' | 'MEDIUM' | 'LOW';
}>();

const { t } = useI18n();

const styles = {
    HIGH: 'bg-confidence-high/20 text-confidence-high',
    MEDIUM: 'bg-confidence-medium/20 text-confidence-medium',
    LOW: 'bg-confidence-low/25 text-muted-foreground',
};
</script>

<template>
    <span
        class="inline-block rounded-full px-2.5 text-[0.7rem] font-bold"
        :class="styles[level]"
        :title="t('confidence.hint')"
    >
        {{ t(`confidence.${level}`) }}
    </span>
</template>
