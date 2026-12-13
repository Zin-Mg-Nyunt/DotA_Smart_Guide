<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import HeroPortrait from '@/components/game/HeroPortrait.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { matchesName } from '@/lib/catalog';
import type { HeroRow } from '@/types/catalog';

const props = defineProps<{
    heroes: HeroRow[];
    /** Heroes already picked elsewhere; they cannot be picked again. */
    taken: string[];
    title: string;
}>();

const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{ pick: [code: string] }>();

const { t } = useI18n();
const query = ref('');

watch(open, () => (query.value = ''));

const shown = computed(() =>
    props.heroes.filter((hero) =>
        matchesName(query.value, hero.name, hero.aliases),
    ),
);

const tone = (hero: HeroRow) =>
    hero.attribute.toLowerCase() as 'str' | 'agi' | 'int';

const pick = (code: string) => {
    emit('pick', code);
    open.value = false;
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="flex max-h-[85vh] flex-col max-sm:h-dvh max-sm:max-h-dvh max-sm:max-w-full max-sm:rounded-none sm:max-w-2xl"
        >
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription class="sr-only">
                    {{ t('catalog.searchHero') }}
                </DialogDescription>
            </DialogHeader>
            <Input
                v-model="query"
                type="search"
                :placeholder="t('catalog.searchHero')"
                :aria-label="t('catalog.searchHero')"
            />
            <p
                v-if="!shown.length"
                class="text-center text-sm text-muted-foreground"
            >
                {{ t('catalog.noResults') }}
            </p>
            <ul class="grid gap-1 overflow-y-auto sm:grid-cols-2">
                <li v-for="hero in shown" :key="hero.code">
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 rounded-md border p-1 text-left text-sm hover:border-primary/60 disabled:opacity-40"
                        :disabled="taken.includes(hero.code)"
                        @click="pick(hero.code)"
                    >
                        <HeroPortrait
                            :name="hero.name"
                            :icon="hero.icon"
                            :tone="tone(hero)"
                            class="size-10 text-xs"
                        />
                        <span class="min-w-0 truncate">{{ hero.name }}</span>
                    </button>
                </li>
            </ul>
        </DialogContent>
    </Dialog>
</template>
