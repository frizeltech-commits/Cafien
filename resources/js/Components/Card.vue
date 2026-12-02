<script setup lang="ts">
withDefaults(
    defineProps<{
        padded?: boolean;
        interactive?: boolean;
    }>(),
    {
        padded: true,
        interactive: false,
    }
);
</script>

<template>
    <div
        class="rounded-2xl border border-slate-200/90 bg-white transition-all duration-200"
        :class="[
            padded ? 'p-6' : '',
            interactive ? 'hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-soft' : '',
        ]"
    >
        <slot />
    </div>
</template>
