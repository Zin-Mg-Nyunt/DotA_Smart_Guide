<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ItemSlot from '@/components/game/ItemSlot.vue';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { matchesName } from '@/lib/catalog';
import type { SimItem } from '@/lib/simulator';

const props = defineProps<{ items: SimItem[] | undefined }>();
const emit = defineEmits<{ pick: [item: SimItem]; close: [] }>();

const { t } = useI18n();
const query = ref('');

const shown = computed(() =>
    (props.items ?? []).filter((item) => matchesName(query.value, item.name)),
);
</script>

<template>
    <div class="space-y-2" @keydown.esc.stop="emit('close')">
        <div class="flex gap-2">
            <Input
                v-model="query"
                v-focus
                type="search"
                :placeholder="t('catalog.searchItem')"
                :aria-label="t('catalog.searchItem')"
            />
            <button
                type="button"
                class="rounded-md border px-3 text-sm whitespace-nowrap"
                @click="emit('close')"
            >
                {{ t('common.cancel') }}
            </button>
        </div>
        <Spinner v-if="!items" class="mx-auto" />
        <p
            v-else-if="!shown.length"
            class="text-center text-sm text-muted-foreground"
        >
            {{ t('catalog.noResults') }}
        </p>
        <ul v-else class="max-h-72 space-y-1 overflow-y-auto">
            <li v-for="item in shown" :key="item.code">
                <button
                    type="button"
                    class="flex w-full items-center gap-2 rounded-md border p-1 text-left text-sm hover:border-primary/60"
                    @click="emit('pick', item)"
                >
                    <ItemSlot
                        :name="item.name"
                        :icon="item.icon"
                        class="size-8"
                    />
                    <span class="min-w-0 flex-1">{{ item.name }}</span>
                    <span class="text-primary">{{ item.cost }}</span>
                </button>
            </li>
        </ul>
    </div>
</template>
