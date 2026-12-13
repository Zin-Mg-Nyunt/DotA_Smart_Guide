<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import UserAvatar from '@/components/app/UserAvatar.vue';
import DeleteUser from '@/components/DeleteUser.vue';
import InputError from '@/components/InputError.vue';
import PreferencesCard from '@/components/PreferencesCard.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { stats as adminStats } from '@/routes/admin';
import { send } from '@/routes/verification';

const page = usePage();
const { t } = useI18n();
// The route is behind `auth`, so a user is always present.
const user = computed(() => page.props.auth.user!);

defineProps<{ googleLinked: boolean }>();
</script>

<template>
    <div class="space-y-5">
        <Head :title="t('settings.profile')" />

        <section class="space-y-4 rounded-lg border bg-card p-5">
            <h2 class="text-lg font-bold text-primary">
                {{ t('settings.profile') }}
            </h2>

            <div class="flex items-center gap-4">
                <UserAvatar :user="user" class="size-16 text-2xl" />
                <div class="min-w-0">
                    <p class="truncate text-lg font-bold">{{ user.name }}</p>
                    <p class="truncate text-sm text-muted-foreground">
                        {{ user.email }}
                    </p>
                </div>
            </div>

            <Form
                v-bind="ProfileController.update.form()"
                class="space-y-4"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid content-start gap-2">
                        <Label for="name">{{ t('auth.name') }}</Label>
                        <Input
                            id="name"
                            name="name"
                            class="h-11"
                            :default-value="user.name"
                            required
                            autocomplete="name"
                        />
                        <InputError :message="errors.name" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="email">{{ t('auth.email') }}</Label>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            class="h-11"
                            :default-value="user.email"
                            required
                            autocomplete="username"
                        />
                        <InputError :message="errors.email" />
                    </div>
                </div>

                <p
                    v-if="user.email_verified_at"
                    class="flex items-center gap-2 text-sm text-sentinel"
                >
                    <Check class="size-4" />
                    {{ t('settings.verified') }}
                </p>
                <div v-else class="text-sm">
                    <p class="text-muted-foreground">
                        {{ t('settings.unverified') }}
                        <Link
                            :href="send()"
                            as="button"
                            class="text-primary underline underline-offset-4"
                        >
                            {{ t('settings.resend') }}
                        </Link>
                    </p>
                    <p
                        v-if="page.props.status === 'verification-link-sent'"
                        class="mt-1 text-sentinel"
                        role="status"
                    >
                        {{ t('auth.verify.sent') }}
                    </p>
                </div>

                <div class="flex justify-end">
                    <Button
                        :disabled="processing"
                        data-test="update-profile-button"
                    >
                        {{ t('common.save') }}
                    </Button>
                </div>
            </Form>
        </section>

        <PreferencesCard />

        <section
            v-if="page.props.auth.can.accessAdmin"
            class="rounded-lg border bg-card p-5"
        >
            <Link :href="adminStats()" class="text-primary underline">
                {{ t('nav.admin') }}
            </Link>
        </section>

        <DeleteUser :google-linked="googleLinked" />
    </div>
</template>
