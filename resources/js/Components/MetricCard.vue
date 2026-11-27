<script setup lang="ts">
import type { Component } from 'vue';

withDefaults(
    defineProps<{
        label: string;
        value: number | string | null;
        icon: Component;
        helperText?: string;
        emptyLabel?: string;
        accent?: 'espresso' | 'caramel' | 'success' | 'muted';
    }>(),
    {
        helperText: '',
        emptyLabel: 'Data belum tersedia',
        accent: 'espresso',
    }
);
</script>

<template>
    <article
        class="flex flex-col justify-between rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-5 shadow-cafien-sm transition hover:border-cafien-caramel/40"
    >
        <div class="flex items-start justify-between gap-3">
            <span class="text-xs font-semibold uppercase tracking-wider text-cafien-muted">
                {{ label }}
            </span>
            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                :class="{
                    'bg-cafien-espresso/10 text-cafien-espresso': accent === 'espresso',
                    'bg-cafien-caramel/15 text-cafien-caramel-dark': accent === 'caramel',
                    'bg-cafien-success-soft text-cafien-success': accent === 'success',
                    'bg-cafien-cream text-cafien-muted': accent === 'muted',
                }"
                aria-hidden="true"
            >
                <component :is="icon" class="h-4 w-4" />
            </div>
        </div>

        <div class="mt-4">
            <p class="text-2xl font-bold tracking-tight text-cafien-espresso sm:text-3xl">
                {{ value !== null && value !== '' ? value : '—' }}
            </p>
            <p
                class="mt-1.5 text-xs"
                :class="value === null || value === '' ? 'text-cafien-muted' : 'text-cafien-ink/75'"
            >
                {{ value !== null && value !== '' ? helperText : emptyLabel }}
            </p>
        </div>
    </article>
</template>
