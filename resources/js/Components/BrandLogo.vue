<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Coffee } from 'lucide-vue-next';
import type { SharedPageProps } from '@/types';

withDefaults(
    defineProps<{
        variant?: 'light' | 'dark';
        compact?: boolean;
        subtitle?: string;
    }>(),
    {
        variant: 'dark',
        compact: false,
        subtitle: '',
    }
);

const page = usePage<SharedPageProps>();
const customLogoUrl = computed(() => page.props.site?.shop_logo_url ?? null);
const shopName = computed(() => page.props.site?.shop_name || 'Cafien');
</script>

<template>
    <div class="inline-flex items-center gap-3 select-none">
        <div
            class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl transition-colors"
            :class="
                variant === 'light'
                    ? 'bg-cafien-caramel/20 text-cafien-offwhite ring-1 ring-cafien-offwhite/20'
                    : 'bg-cafien-espresso text-cafien-offwhite shadow-cafien-sm'
            "
            aria-hidden="true"
        >
            <img
                v-if="customLogoUrl"
                :src="customLogoUrl"
                alt=""
                width="40"
                height="40"
                class="h-full w-full object-contain p-1"
            />
            <Coffee v-else class="h-5 w-5 stroke-[2]" />
        </div>
        <div v-if="!compact" class="flex flex-col">
            <span
                class="font-display text-xl font-semibold tracking-tight leading-none"
                :class="variant === 'light' ? 'text-cafien-offwhite' : 'text-cafien-espresso'"
            >
                {{ shopName }}
            </span>
            <span
                v-if="subtitle"
                class="mt-1 text-[11px] font-medium tracking-wide"
                :class="variant === 'light' ? 'text-cafien-cream/75' : 'text-cafien-muted'"
            >
                {{ subtitle }}
            </span>
        </div>
    </div>
</template>
