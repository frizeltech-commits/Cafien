<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Coffee } from 'lucide-vue-next';
import { formatRupiah } from '@/utils/format';
import type { PublicProduct } from '@/types';

defineProps<{
    product: PublicProduct;
}>();
</script>

<template>
    <article
        class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-soft"
    >
        <Link
            :href="route('public.menu.show', product.slug)"
            class="relative block aspect-[4/3] overflow-hidden bg-brand-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-600"
        >
            <img
                v-if="product.image_url"
                :src="product.image_url"
                :alt="product.name"
                width="640"
                height="480"
                loading="lazy"
                class="h-full w-full object-cover object-center transition-transform duration-500 ease-out group-hover:scale-[1.04]"
            />
            <div
                v-else
                class="flex h-full w-full flex-col items-center justify-center bg-brand-50 text-brand-700/60"
            >
                <Coffee class="h-10 w-10 stroke-[1.5]" aria-hidden="true" />
                <span class="mt-2 text-xs font-semibold">Cafien Craft</span>
            </div>

            <div class="absolute left-3 top-3 flex flex-wrap items-center gap-1.5">
                <span
                    v-if="product.availability_status === 'sold_out'"
                    class="rounded-lg bg-slate-900/90 px-2.5 py-1 text-[11px] font-semibold text-white"
                >
                    Habis
                </span>
                <span
                    v-else
                    class="rounded-lg bg-white/95 px-2.5 py-1 text-[11px] font-semibold text-brand-800"
                >
                    Tersedia
                </span>
                <span
                    v-if="product.is_featured"
                    class="rounded-lg bg-brand-700 px-2.5 py-1 text-[11px] font-semibold text-white"
                >
                    Pilihan
                </span>
            </div>
        </Link>

        <div class="flex flex-1 flex-col p-5">
            <div class="flex items-center justify-between gap-2">
                <span
                    v-if="product.category"
                    class="text-xs font-semibold text-brand-700"
                >
                    {{ product.category.name }}
                </span>
                <span class="text-sm font-bold text-slate-900">
                    {{ formatRupiah(product.price) }}
                </span>
            </div>

            <h3 class="mt-2 text-base font-bold text-slate-900 group-hover:text-brand-800">
                <Link
                    :href="route('public.menu.show', product.slug)"
                    class="focus:outline-none focus-visible:underline"
                >
                    {{ product.name }}
                </Link>
            </h3>

            <p v-if="product.description" class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-600">
                {{ product.description }}
            </p>

            <div class="mt-auto pt-4">
                <Link
                    :href="route('public.menu.show', product.slug)"
                    class="inline-flex min-h-[36px] items-center text-xs font-semibold text-brand-700 transition hover:text-brand-900 focus:outline-none focus-visible:underline"
                >
                    Lihat detail menu
                </Link>
            </div>
        </div>
    </article>
</template>
