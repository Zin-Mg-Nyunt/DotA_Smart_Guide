<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import AccountMenu from '@/components/app/AccountMenu.vue';
import AppBrand from '@/components/app/AppBrand.vue';
import LanguageToggle from '@/components/app/LanguageToggle.vue';
import VersionSelect from '@/components/app/VersionSelect.vue';
import { Button } from '@/components/ui/button';
import { useNavigation } from '@/composables/useNavigation';
import { login, register } from '@/routes';

const page = usePage();
const { t } = useI18n();
const { entries, isActive } = useNavigation();
</script>

<template>
    <header class="sticky top-0 z-30 border-b bg-chrome">
        <div
            class="mx-auto flex h-16 max-w-7xl items-center gap-2 px-4 sm:gap-4 lg:h-[4.5rem] lg:gap-8"
        >
            <AppBrand />

            <nav class="hidden gap-1 lg:flex" :aria-label="t('nav.main')">
                <Link
                    v-for="entry in entries"
                    :key="entry.key"
                    :href="entry.href"
                    class="flex items-center gap-1.5 rounded-md border-b-2 border-transparent px-3 py-1.5 font-medium whitespace-nowrap hover:bg-secondary"
                    :class="{
                        'border-primary bg-secondary text-primary': isActive(
                            entry.href,
                        ),
                    }"
                    :title="entry.locked ? t('nav.locked') : undefined"
                >
                    {{ t(`nav.${entry.key}`) }}
                    <Lock
                        v-if="entry.locked"
                        class="size-3.5 text-muted-foreground"
                        :aria-label="t('nav.locked')"
                    />
                </Link>
            </nav>

            <div class="ml-auto flex items-center gap-2 lg:gap-3">
                <LanguageToggle />
                <VersionSelect />
                <div class="hidden items-center gap-2 lg:flex">
                    <AccountMenu
                        v-if="page.props.auth.user"
                        :user="page.props.auth.user"
                    />
                    <template v-else>
                        <Button variant="outline" as-child>
                            <Link :href="login()">{{ t('nav.login') }}</Link>
                        </Button>
                        <Button as-child>
                            <Link :href="register()">
                                {{ t('nav.register') }}
                            </Link>
                        </Button>
                    </template>
                </div>
            </div>
        </div>
    </header>
</template>
