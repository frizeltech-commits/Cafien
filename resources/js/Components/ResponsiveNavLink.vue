<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps(['href', 'active']);

const classes = computed(() =>
    props.active
        ? 'block w-full rounded-xl bg-brand-50 px-4 py-2.5 text-left text-sm font-semibold text-brand-800 transition duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600'
        : 'block w-full rounded-xl px-4 py-2.5 text-left text-sm font-medium text-slate-700 transition duration-150 hover:bg-brand-50/70 hover:text-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600'
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
