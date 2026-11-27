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
        class="group flex flex-col overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite shadow-cafien-sm transition hover:border-cafien-caramel/50 hover:shadow-cafien-md"
    >
        <Link
            :href="route('public.menu.show', product.slug)"
            class="relative block aspect-[4/3] overflow-hidden bg-cafien-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-cafien-caramel"
        >
            <img
                v-if="product.image_url"
                :src="product.image_url"
                :alt="product.name"
                loading="lazy"
                class="h-full w-full object-cover object-center transition duration-300 group-hover:scale-[1.03]"
            />
            <div
                v-else
                class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br from-cafien-cream to-cafien-cream-deep/70 text-cafien-roast/50"
            >
                <Coffee class="h-10 w-10 stroke-[1.5]" aria-hidden="true" />
                <span class="mt-2 text-[11px] font-medium tracking-wide uppercase">Cafien Craft</span>
            </div>

            <div class="absolute left-3 top-3 flex flex-wrap items-center gap-1.5">
                <span
                    v-if="product.availability_status === 'sold_out'"
                    class="rounded-full bg-cafien-espresso/90 px-2.5 py-1 text-[11px] font-semibold text-cafien-offwhite backdrop-blur-sm"
                >
                    Sold Out
                </span>
                <span
                    v-else
                    class="rounded-full bg-cafien-offwhite/90 px-2.5 py-1 text-[11px] font-semibold text-cafien-success backdrop-blur-sm"
                >
                    Available
                </span>
                <span
                    v-if="product.is_featured"
                    class="rounded-full bg-cafien-caramel px-2.5 py-1 text-[11px] font-semibold text-cafien-offwhite"
                >
                    Popular
                </span>
            </div>
        </Link>

        <div class="flex flex-1 flex-col p-5">
            <div class="flex items-center justify-between gap-2">
                <span
                    v-if="product.category"
                    class="text-[11px] font-semibold uppercase tracking-wider text-cafien-caramel-dark"
                >
                    {{ product.category.name }}
                </span>
                <span class="text-sm font-bold text-cafien-espresso">
                    {{ formatRupiah(product.price) }}
                </span>
            </div>

            <h3 class="mt-2 text-base font-bold text-cafien-espresso group-hover:text-cafien-roast">
                <Link
                    :href="route('public.menu.show', product.slug)"
                    class="focus:outline-none focus-visible:underline"
                >
                    {{ product.name }}
                </Link>
            </h3>

            <p v-if="product.description" class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-cafien-muted">
                {{ product.description }}
            </p>

            <div class="mt-auto pt-4">
                <Link
                    :href="route('public.menu.show', product.slug)"
                    class="inline-flex items-center text-xs font-semibold text-cafien-roast transition hover:text-cafien-caramel-dark focus:outline-none focus-visible:underline"
                >
                    View details &rarr;
                </Link>
            </div>
        </div>
    </article>
</template>
