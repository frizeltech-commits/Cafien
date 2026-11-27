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
        class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
        :class="[
            active
                ? 'bg-cafien-caramel text-cafien-offwhite shadow-cafien-sm'
                : 'text-cafien-cream/85 hover:bg-cafien-roast hover:text-cafien-offwhite',
            collapsed ? 'justify-center px-2.5' : '',
        ]"
        :aria-current="active ? 'page' : undefined"
        @click="emit('navigate')"
    >
        <component :is="icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
        <span v-if="!collapsed" class="truncate">{{ label }}</span>
    </Link>

    <div
        v-else
        :title="collapsed ? `${label}${badge ? ` (${badge})` : ''}` : undefined"
        aria-disabled="true"
        class="flex cursor-not-allowed items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm font-medium text-cafien-cream/40 select-none"
        :class="collapsed ? 'justify-center px-2.5' : ''"
    >
        <div class="flex min-w-0 items-center gap-3">
            <component :is="icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
            <span v-if="!collapsed" class="truncate">{{ label }}</span>
        </div>
        <span
            v-if="!collapsed && badge"
            class="shrink-0 rounded-full border border-cafien-offwhite/15 bg-cafien-offwhite/5 px-2 py-0.5 text-[10px] font-medium tracking-wide text-cafien-cream/55"
        >
            {{ badge }}
        </span>
    </div>
</template>
