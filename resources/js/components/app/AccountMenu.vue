<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserAvatar from '@/components/app/UserAvatar.vue';
import UserMenuContent from '@/components/UserMenuContent.vue';
import type { User } from '@/types';

defineProps<{
    user: User;
}>();
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger
            class="flex items-center gap-2 rounded-full border py-1 pr-3 pl-1 text-sm font-semibold hover:bg-secondary"
            data-test="account-menu"
        >
            <UserAvatar :user="user" class="size-7" />
            <span class="max-w-32 truncate">{{ user.name }}</span>
            <ChevronDown class="size-3.5 text-muted-foreground" />
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-56">
            <UserMenuContent :user="user" />
        </DropdownMenuContent>
    </DropdownMenu>
</template>
