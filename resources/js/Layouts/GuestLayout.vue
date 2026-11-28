<script setup>
import BrandLogo from '@/Components/BrandLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-[#FAFFFB] px-4 py-10">
        <Link
            href="/"
            class="mb-6 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
        >
            <BrandLogo variant="dark" subtitle="Specialty Coffee" />
        </Link>

        <div class="w-full overflow-hidden rounded-2xl border border-slate-200 bg-white p-8 shadow-soft sm:max-w-md">
            <slot />
        </div>
    </div>
</template>
