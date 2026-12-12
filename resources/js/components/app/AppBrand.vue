<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import BrandMark from '@/components/app/BrandMark.vue';
import { home } from '@/routes';
</script>

<template>
    <Link :href="home()" class="flex items-center gap-2.5">
        <BrandMark class="size-9 shrink-0" />
        <span class="font-heading leading-tight">
            <span class="block text-lg font-bold text-primary">DotA</span>
            <span
                class="block text-[0.65rem] tracking-[0.18em] text-muted-foreground uppercase"
            >
                Smart Guide
            </span>
        </span>
    </Link>
</template>
