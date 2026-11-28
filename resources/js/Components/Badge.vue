<script setup lang="ts">
withDefaults(
    defineProps<{
        variant?: 'brand' | 'success' | 'warning' | 'danger' | 'neutral';
    }>(),
    {
        variant: 'brand',
    }
);
</script>

<template>
    <span
        class="inline-flex items-center rounded-lg border px-2.5 py-0.5 text-xs font-semibold"
        :class="{
            'border-brand-200 bg-brand-50 text-brand-800': variant === 'brand' || variant === 'success',
            'border-amber-200 bg-amber-50 text-amber-800': variant === 'warning',
            'border-red-200 bg-red-50 text-red-800': variant === 'danger',
            'border-slate-200 bg-slate-100 text-slate-700': variant === 'neutral',
        }"
    >
        <slot />
    </span>
</template>
