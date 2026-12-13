<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthSplit from '@/components/auth/AuthSplit.vue';
import GoogleButton from '@/components/auth/GoogleButton.vue';
import BrandMark from '@/components/app/BrandMark.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineProps<{
    status?: string;
    canResetPassword: boolean;
    googleEnabled: boolean;
}>();

const { t } = useI18n();

const benefits = [
    'benefitMatch',
    'benefitBuilds',
    'benefitCompare',
    'benefitPrefs',
];
</script>

<template>
    <AuthSplit active="login">
        <Head :title="t('auth.login.title')" />

        <template #aside>
            <BrandMark class="mb-6 h-28 w-28" />
            <h1 class="mb-4 text-3xl font-bold">
                {{ t('auth.login.welcome') }}
            </h1>
            <p class="mb-4 text-muted-foreground">
                {{ t('auth.login.benefits') }}
            </p>
            <ul class="space-y-2">
                <li
                    v-for="benefit in benefits"
                    :key="benefit"
                    class="flex items-baseline gap-3"
                >
                    <span class="text-sentinel" aria-hidden="true">◆</span>
                    {{ t(`auth.login.${benefit}`) }}
                </li>
            </ul>
        </template>

        <p v-if="status" class="mb-4 text-center text-sm text-sentinel">
            {{ status }}
        </p>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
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
                    required
                    v-focus
                    autocomplete="email"
                    placeholder="you@example.com"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">{{ t('auth.password') }}</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    class="h-11"
                    required
                    autocomplete="current-password"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <Label for="remember" class="flex items-center gap-2">
                    <Checkbox id="remember" name="remember" />
                    <span>{{ t('auth.login.remember') }}</span>
                </Label>
                <TextLink
                    v-if="canResetPassword"
                    :href="request()"
                    class="text-sm"
                >
                    {{ t('auth.login.forgot') }}
                </TextLink>
            </div>

            <Button
                type="submit"
                class="h-11 w-full font-bold"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                {{ t('auth.login.submit') }}
            </Button>

            <p class="text-center text-sm text-muted-foreground">
                {{ t('auth.login.noAccount') }}
                <TextLink :href="register()">
                    {{ t('auth.login.signUp') }}
                </TextLink>
            </p>
        </Form>

        <GoogleButton v-if="googleEnabled" class="mt-4" />
    </AuthSplit>
</template>
