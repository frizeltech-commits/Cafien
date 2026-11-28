<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps(['href', 'active']);

const classes = computed(() =>
    props.active
        ? 'inline-flex min-h-[40px] items-center rounded-xl bg-brand-50 px-3.5 py-2 text-sm font-semibold text-brand-800 transition duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600'
        : 'inline-flex min-h-[40px] items-center rounded-xl px-3.5 py-2 text-sm font-medium text-slate-600 transition duration-150 hover:bg-brand-50/70 hover:text-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600'
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
