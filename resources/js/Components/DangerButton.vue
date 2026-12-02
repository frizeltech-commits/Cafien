<script setup>
defineProps({
    type: {
        type: String,
        default: 'submit',
    },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-cafien-danger px-5 py-2.5 text-sm font-semibold text-white transition-all duration-150 hover:bg-red-800 active:scale-[0.98] active:bg-red-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2 disabled:opacity-50 disabled:active:scale-100"
    >
        <slot />
    </button>
</template>
