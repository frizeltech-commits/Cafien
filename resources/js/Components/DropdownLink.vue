<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <Link
        class="block w-full rounded-lg px-4 py-2 text-left text-sm leading-5 text-slate-700 transition duration-150 hover:bg-brand-50 hover:text-brand-800 focus:outline-none focus-visible:bg-brand-50 focus-visible:text-brand-800"
    >
        <slot />
    </Link>
</template>
