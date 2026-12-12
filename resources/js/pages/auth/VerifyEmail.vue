<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Mail } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import AuthCard from '@/components/auth/AuthCard.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineProps<{
    status?: string;
}>();

const page = usePage();
const { t } = useI18n();
</script>

<template>
    <div class="flex justify-center lg:py-8">
        <Head :title="t('auth.verify.title')" />

        <AuthCard class="text-center">
            <span
                class="mx-auto mb-4 flex size-16 items-center justify-center rounded-full border border-primary text-primary"
            >
                <Mail class="size-6" />
            </span>
            <h1 class="mb-3 text-2xl font-bold">
                {{ t('auth.verify.title') }}
            </h1>
            <p class="mb-4 text-sm text-muted-foreground">
                <strong class="text-foreground">
                    {{ page.props.auth.user?.email }}
                </strong>
                {{ t('auth.verify.body') }}
            </p>

            <dl
                class="mb-4 space-y-1 rounded-md border bg-background p-3 text-left text-sm"
            >
                <div class="flex justify-between gap-3">
                    <dt>{{ t('auth.verify.browse') }}</dt>
                    <dd class="text-sentinel">
                        {{ t('auth.verify.available') }}
                    </dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt>{{ t('auth.verify.protected') }}</dt>
                    <dd class="text-primary">
                        {{ t('auth.verify.afterVerify') }}
                    </dd>
                </div>
            </dl>

            <p
                v-if="status === 'verification-link-sent'"
                class="mb-4 text-sm text-sentinel"
                role="status"
            >
                {{ t('auth.verify.sent') }}
            </p>

            <Form v-bind="send.form()" v-slot="{ processing }">
                <Button class="h-11 w-full font-bold" :disabled="processing">
                    <Spinner v-if="processing" />
                    {{ t('auth.verify.resend') }}
                </Button>
            </Form>

            <p class="mt-4 flex justify-center gap-5 text-sm">
                <TextLink :href="edit()">
                    {{ t('auth.verify.changeEmail') }}
                </TextLink>
                <TextLink :href="logout()" as="button">
                    {{ t('nav.logout') }}
                </TextLink>
            </p>
        </AuthCard>
    </div>
</template>
