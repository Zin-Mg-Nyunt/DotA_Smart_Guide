<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { LogOut, Settings, Shield } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { logout } from '@/routes';
import { stats as adminStats } from '@/routes/admin';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

defineProps<{
    user: User;
}>();

const { t } = useI18n();

const handleLogout = () => {
    router.flushAll();
};
</script>

<template>
    <DropdownMenuLabel class="font-normal">
        <span class="block truncate font-semibold">{{ user.name }}</span>
        <span class="block truncate text-xs text-muted-foreground">
            {{ user.email }}
        </span>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link class="block w-full cursor-pointer" :href="edit()" prefetch>
                <Settings class="mr-2 h-4 w-4" />
                {{ t('nav.settings') }}
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem
            v-if="$page.props.auth.can.accessAdmin"
            :as-child="true"
        >
            <Link class="block w-full cursor-pointer" :href="adminStats()">
                <Shield class="mr-2 h-4 w-4" />
                {{ t('nav.admin') }}
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Link
            class="block w-full cursor-pointer"
            :href="logout()"
            @click="handleLogout"
            as="button"
            data-test="logout-button"
        >
            <LogOut class="mr-2 h-4 w-4" />
            {{ t('nav.logout') }}
        </Link>
    </DropdownMenuItem>
</template>
