<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthCard from '@/components/auth/AuthCard.vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineProps<{
    status?: string;
}>();

const { t } = useI18n();
</script>

<template>
    <div class="flex justify-center lg:py-8">
        <Head :title="t('auth.forgot.title')" />

        <AuthCard>
            <h1 class="mb-2 text-2xl font-bold">
                {{ t('auth.forgot.title') }}
            </h1>
            <p class="mb-5 text-sm text-muted-foreground">
                {{ t('auth.forgot.intro') }}
            </p>

            <Form
                v-bind="email.form()"
                v-slot="{ errors, processing }"
                class="flex flex-col gap-4"
            >
                <div class="grid gap-2">
                    <Label for="email">{{ t('auth.email') }}</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        class="h-11"
                        autocomplete="email"
                        v-focus
                        placeholder="you@example.com"
                    />
                    <InputError :message="errors.email" />
                </div>

                <Button
                    class="h-11 w-full font-bold"
                    :disabled="processing"
                    data-test="email-password-reset-link-button"
                >
                    <Spinner v-if="processing" />
                    {{ t('auth.forgot.submit') }}
                </Button>
            </Form>

            <p
                v-if="status"
                class="mt-4 rounded-md border border-sentinel/50 bg-sentinel/10 p-3 text-sm"
                role="status"
            >
                {{ status }}
            </p>

            <p class="mt-4 text-center text-sm">
                <TextLink :href="login()">{{ t('auth.forgot.back') }}</TextLink>
            </p>
        </AuthCard>
    </div>
</template>
