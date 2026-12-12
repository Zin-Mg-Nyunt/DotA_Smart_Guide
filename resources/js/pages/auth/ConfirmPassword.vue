<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthCard from '@/components/auth/AuthCard.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/confirm';

const { t } = useI18n();
</script>

<template>
    <div class="flex justify-center lg:py-8">
        <Head :title="t('auth.confirm.title')" />

        <AuthCard>
            <h1 class="mb-2 text-2xl font-bold">
                {{ t('auth.confirm.title') }}
            </h1>
            <p class="mb-5 text-sm text-muted-foreground">
                {{ t('auth.confirm.intro') }}
            </p>

            <Form
                v-bind="store.form()"
                reset-on-success
                v-slot="{ errors, processing }"
                class="flex flex-col gap-4"
            >
                <div class="grid gap-2">
                    <Label for="password">{{ t('auth.password') }}</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        class="h-11"
                        required
                        autocomplete="current-password"
                        autofocus
                    />
                    <InputError :message="errors.password" />
                </div>

                <Button
                    class="h-11 w-full font-bold"
                    :disabled="processing"
                    data-test="confirm-password-button"
                >
                    <Spinner v-if="processing" />
                    {{ t('auth.confirm.submit') }}
                </Button>
            </Form>
        </AuthCard>
    </div>
</template>
