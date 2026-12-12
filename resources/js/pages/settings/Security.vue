<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

defineProps<{
    passwordRules: string;
}>();

const { t } = useI18n();
</script>

<template>
    <section class="space-y-4 rounded-lg border bg-card p-5">
        <Head :title="t('settings.password')" />

        <h2 class="text-lg font-bold text-primary">
            {{ t('settings.changePassword') }}
        </h2>

        <Form
            v-bind="SecurityController.update.form()"
            :options="{ preserveScroll: true }"
            reset-on-success
            :reset-on-error="[
                'password',
                'password_confirmation',
                'current_password',
            ]"
            class="space-y-4"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="current_password">
                    {{ t('settings.currentPassword') }}
                </Label>
                <PasswordInput
                    id="current_password"
                    name="current_password"
                    class="h-11"
                    autocomplete="current-password"
                />
                <InputError :message="errors.current_password" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid content-start gap-2">
                    <Label for="password">{{ t('auth.newPassword') }}</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        class="h-11"
                        autocomplete="new-password"
                        :passwordrules="passwordRules"
                    />
                    <InputError :message="errors.password" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="password_confirmation">
                        {{ t('auth.confirmPassword') }}
                    </Label>
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        class="h-11"
                        autocomplete="new-password"
                        :passwordrules="passwordRules"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>
            </div>

            <div class="flex justify-end">
                <Button
                    :disabled="processing"
                    data-test="update-password-button"
                >
                    {{ t('common.save') }}
                </Button>
            </div>
        </Form>
    </section>
</template>
