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
        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-cafien-danger px-5 py-2.5 text-sm font-semibold text-white transition duration-150 hover:bg-red-800 active:bg-red-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2 disabled:opacity-50"
    >
        <slot />
    </button>
</template>
