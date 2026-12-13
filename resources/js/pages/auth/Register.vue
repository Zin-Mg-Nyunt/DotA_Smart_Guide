<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthSplit from '@/components/auth/AuthSplit.vue';
import GoogleButton from '@/components/auth/GoogleButton.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
    googleEnabled: boolean;
}>();

const { t } = useI18n();
</script>

<template>
    <AuthSplit active="register">
        <Head :title="t('auth.register.title')" />

        <template #aside>
            <p
                class="mb-3 text-sm font-bold tracking-widest text-sentinel uppercase"
            >
                {{ t('auth.register.eyebrow') }}
            </p>
            <h1 class="mb-4 text-3xl font-bold">
                {{ t('auth.register.headline') }}
            </h1>
            <p class="mb-6 text-muted-foreground">
                {{ t('auth.register.intro') }}
            </p>
            <div class="inline-block rounded-md border bg-card p-4">
                <p class="font-heading text-2xl font-bold text-primary">
                    4 · 3 · 3 · 6
                </p>
                <p class="text-sm text-muted-foreground">
                    {{ t('auth.register.phases') }}
                </p>
            </div>
        </template>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-4"
        >
            <div class="grid gap-2">
                <Label for="name">{{ t('auth.name') }}</Label>
                <Input
                    id="name"
                    type="text"
                    name="name"
                    class="h-11"
                    required
                    v-focus
                    autocomplete="name"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">{{ t('auth.email') }}</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    class="h-11"
                    required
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
                    autocomplete="new-password"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">
                    {{ t('auth.confirmPassword') }}
                </Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    class="h-11"
                    required
                    autocomplete="new-password"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="h-11 w-full font-bold"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                {{ t('auth.register.submit') }}
            </Button>

            <p class="text-center text-sm text-muted-foreground">
                {{ t('auth.register.haveAccount') }}
                <TextLink :href="login()">{{ t('nav.login') }}</TextLink>
            </p>
        </Form>

        <GoogleButton v-if="googleEnabled" class="mt-4" />
    </AuthSplit>
</template>
