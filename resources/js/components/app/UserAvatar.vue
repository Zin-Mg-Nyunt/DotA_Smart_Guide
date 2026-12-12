<script setup lang="ts">
import { computed } from 'vue';
import type { User } from '@/types';

const props = defineProps<{
    user: User;
}>();

const initial = computed(() => props.user.name.trim().charAt(0).toUpperCase());
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center overflow-hidden rounded-full border border-sentinel bg-sentinel/20 font-bold text-sentinel"
    >
        <img
            v-if="user.avatar_url"
            :src="user.avatar_url"
            alt=""
            class="size-full object-cover"
        />
        <template v-else>{{ initial }}</template>
    </span>
</template>
