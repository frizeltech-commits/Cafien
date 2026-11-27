<script setup lang="ts">
import { Coffee } from 'lucide-vue-next';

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
</script>

<template>
    <div class="inline-flex items-center gap-3 select-none">
        <div
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl transition-colors"
            :class="
                variant === 'light'
                    ? 'bg-cafien-caramel/20 text-cafien-offwhite ring-1 ring-cafien-offwhite/20'
                    : 'bg-cafien-espresso text-cafien-offwhite shadow-cafien-sm'
            "
            aria-hidden="true"
        >
            <Coffee class="h-5 w-5 stroke-[2]" />
        </div>
        <div v-if="!compact" class="flex flex-col">
            <span
                class="text-xl font-bold tracking-tight leading-none"
                :class="variant === 'light' ? 'text-cafien-offwhite' : 'text-cafien-espresso'"
            >
                Cafien
            </span>
            <span
                v-if="subtitle"
                class="mt-1 text-[11px] font-medium tracking-wider uppercase"
                :class="variant === 'light' ? 'text-cafien-cream/70' : 'text-cafien-muted'"
            >
                {{ subtitle }}
            </span>
        </div>
    </div>
</template>
