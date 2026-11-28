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
        class="rounded-2xl border border-slate-200/90 bg-white transition-colors duration-200"
        :class="[
            padded ? 'p-6' : '',
            interactive ? 'hover:border-brand-300' : '',
        ]"
    >
        <slot />
    </div>
</template>
