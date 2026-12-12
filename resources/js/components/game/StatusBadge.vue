<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    /** knowledge_status exactly as it appears in the data. */
    status: string;
}>();

const styles: Record<string, string> = {
    VERIFIED: 'border-status-verified text-status-verified',
    STRONGLY_SUPPORTED: 'border-status-supported text-status-supported',
    PROVISIONAL: 'border-status-provisional text-status-provisional',
    PARTIALLY_VERIFIED: 'border-status-provisional text-status-provisional',
    CONFLICTED: 'border-status-conflicted text-status-conflicted',
    INHERITED: 'border-status-inherited text-status-inherited',
    UNVERIFIED: 'border-status-conflicted text-status-conflicted',
};

const style = computed(
    () => styles[props.status] ?? 'border-status-unknown text-status-unknown',
);
</script>

<template>
    <span
        class="inline-block rounded-sm border px-1.5 text-[0.65rem] font-bold tracking-wide"
        :class="style"
    >
        {{ status }}
    </span>
</template>
