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
        class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 transition-colors hover:border-brand-300"
    >
        <div class="flex items-start justify-between gap-3">
            <span class="text-xs font-semibold text-slate-600">
                {{ label }}
            </span>
            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                :class="{
                    'bg-brand-900/10 text-brand-900': accent === 'espresso',
                    'bg-brand-100 text-brand-800': accent === 'caramel',
                    'bg-brand-50 text-brand-700': accent === 'success',
                    'bg-slate-100 text-slate-600': accent === 'muted',
                }"
                aria-hidden="true"
            >
                <component :is="icon" class="h-4 w-4" />
            </div>
        </div>

        <div class="mt-4">
            <p class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                {{ value !== null && value !== '' ? value : '-' }}
            </p>
            <p
                class="mt-1.5 text-xs"
                :class="value === null || value === '' ? 'text-slate-500' : 'text-slate-600'"
            >
                {{ value !== null && value !== '' ? helperText : emptyLabel }}
            </p>
        </div>
    </article>
</template>
