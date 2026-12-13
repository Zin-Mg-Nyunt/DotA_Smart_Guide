<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import FeedbackFlag from '@/components/feedback/FeedbackFlag.vue';
import DerivedNote from '@/components/game/DerivedNote.vue';
import ItemSlot from '@/components/game/ItemSlot.vue';
import StatusBadge from '@/components/game/StatusBadge.vue';
import TrText from '@/components/game/TrText.vue';
import { show } from '@/routes/items';
import type { Builds } from '@/types/catalog';

defineProps<{ builds: Builds; heroCode: string }>();

const { t, te } = useI18n();

const phases = ['START', 'EARLY', 'CORE', 'LATE'] as const;

const source = (code: string) =>
    te(`build.source.${code}`) ? t(`build.source.${code}`) : code;
</script>

<template>
    <div class="space-y-4">
        <section
            v-for="phase in phases"
            :key="phase"
            class="rounded-lg border bg-card p-4"
        >
            <h2 class="mb-3 font-heading font-bold text-primary">
                {{ phase }}
                <span class="font-sans text-xs text-muted-foreground">
                    {{ t(`build.phase.${phase}`) }}
                </span>
            </h2>
            <ul class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                <li
                    v-for="(item, i) in builds[phase]"
                    :key="i"
                    class="flex gap-2 rounded-md border p-2"
                >
                    <ItemSlot :name="item.name" :icon="item.icon" />
                    <div class="min-w-0 flex-1 text-sm">
                        <p class="font-bold">
                            <Link
                                v-if="item.listed"
                                :href="show.url(item.code)"
                                class="hover:text-primary"
                            >
                                {{ item.name }}
                            </Link>
                            <span v-else>{{ item.name }}</span>
                            <span class="ml-1 text-primary">{{
                                item.cost
                            }}</span>
                        </p>
                        <TrText
                            v-if="item.reason"
                            :field="{ en: item.reason }"
                            class="block text-xs text-muted-foreground"
                        />
                        <p class="flex flex-wrap gap-1 text-xs">
                            <span class="text-muted-foreground">
                                {{ source(item.source) }}
                            </span>
                            <StatusBadge
                                v-if="item.status"
                                :status="item.status"
                            />
                        </p>
                    </div>
                    <FeedbackFlag
                        type="build_item"
                        :code="`${heroCode}/${phase}/${i}`"
                        :name="item.name"
                        :icon="item.icon"
                    />
                </li>
            </ul>
        </section>
        <DerivedNote />
    </div>
</template>
