<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Component } from 'vue';

withDefaults(
    defineProps<{
        label: string;
        icon: Component;
        href?: string;
        active?: boolean;
        disabled?: boolean;
        badge?: string;
        collapsed?: boolean;
    }>(),
    {
        href: undefined,
        active: false,
        disabled: false,
        badge: '',
        collapsed: false,
    }
);

const emit = defineEmits<{
    (e: 'navigate'): void;
}>();
</script>

<template>
    <Link
        v-if="!disabled && href"
        :href="href"
        :title="collapsed ? label : undefined"
        :aria-label="collapsed ? label : undefined"
        class="group relative flex min-h-[44px] items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-300"
        :class="[
            active
                ? 'bg-brand-700 font-semibold text-white ring-1 ring-brand-500/40'
                : 'font-medium text-brand-100/85 hover:bg-brand-800 hover:text-white',
            collapsed ? 'justify-center px-2.5' : '',
        ]"
        :aria-current="active ? 'page' : undefined"
        @click="emit('navigate')"
    >
        <component
            :is="icon"
            class="h-4 w-4 shrink-0"
            :class="active ? 'text-white' : 'text-brand-200/80 group-hover:text-white'"
            aria-hidden="true"
        />
        <span v-if="!collapsed" class="truncate">{{ label }}</span>
    </Link>

    <div
        v-else
        :title="collapsed ? `${label}${badge ? ` (${badge})` : ''}` : undefined"
        aria-disabled="true"
        class="flex min-h-[44px] cursor-not-allowed items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm font-medium text-brand-200/40 select-none"
        :class="collapsed ? 'justify-center px-2.5' : ''"
    >
        <div class="flex min-w-0 items-center gap-3">
            <component :is="icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
            <span v-if="!collapsed" class="truncate">{{ label }}</span>
        </div>
        <span
            v-if="!collapsed && badge"
            class="shrink-0 rounded-md border border-white/15 bg-white/5 px-2 py-0.5 text-[10px] font-medium text-brand-100/60"
        >
            {{ badge }}
        </span>
    </div>
</template>
