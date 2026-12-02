<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Coffee } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import { formatRupiah } from '@/utils/format';
import type { PublicProduct } from '@/types';

const props = defineProps<{
    product: PublicProduct;
    relatedProducts: PublicProduct[];
}>();
</script>

<template>
    <Head :title="props.product.name" />

    <PublicLayout>
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-xs text-cafien-muted">
                <Link :href="route('home')" class="hover:text-cafien-espresso">Home</Link>
                <span aria-hidden="true">/</span>
                <Link :href="route('public.menu.index')" class="hover:text-cafien-espresso">Menu</Link>
                <template v-if="props.product.category">
                    <span aria-hidden="true">/</span>
                    <Link
                        :href="route('public.menu.index', { category: props.product.category.slug })"
                        class="hover:text-cafien-espresso"
                    >
                        {{ props.product.category.name }}
                    </Link>
                </template>
                <span aria-hidden="true">/</span>
                <span class="font-medium text-cafien-espresso">{{ props.product.name }}</span>
            </nav>

            <!-- Product Detail Card -->
            <article class="overflow-hidden rounded-3xl border border-cafien-cream-deep bg-cafien-offwhite shadow-cafien-sm">
                <div class="grid grid-cols-1 lg:grid-cols-12">
                    <div class="relative aspect-[4/3] bg-cafien-cream lg:col-span-6 lg:aspect-auto lg:min-h-[380px]">
                        <img
                            v-if="props.product.image_url"
                            :src="props.product.image_url"
                            :alt="props.product.name"
                            width="800"
                            height="600"
                            fetchpriority="high"
                            class="h-full w-full object-cover object-center"
                        />
                        <div
                            v-else
                            class="flex h-full min-h-[280px] w-full flex-col items-center justify-center bg-gradient-to-br from-cafien-cream to-cafien-cream-deep/70 text-cafien-roast/50"
                        >
                            <Coffee class="h-14 w-14 stroke-[1.5]" aria-hidden="true" />
                            <span class="mt-2.5 text-xs font-semibold uppercase tracking-widest">Cafien Signature</span>
                        </div>
                    </div>

                    <div class="flex flex-col justify-between p-6 sm:p-10 lg:col-span-6">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    v-if="props.product.category"
                                    class="rounded-full bg-cafien-cream px-3 py-1 text-xs font-semibold text-cafien-roast"
                                >
                                    {{ props.product.category.name }}
                                </span>
                                <span
                                    v-if="props.product.availability_status === 'sold_out'"
                                    class="rounded-full bg-cafien-espresso px-3 py-1 text-xs font-semibold text-cafien-offwhite"
                                >
                                    Sold Out
                                </span>
                                <span
                                    v-else
                                    class="rounded-full bg-cafien-success-soft px-3 py-1 text-xs font-semibold text-cafien-success"
                                >
                                    Available
                                </span>
                            </div>

                            <h1 class="text-3xl font-bold tracking-tight text-cafien-espresso sm:text-4xl">
                                {{ props.product.name }}
                            </h1>

                            <p class="text-2xl font-bold text-cafien-caramel-dark">
                                {{ formatRupiah(props.product.price) }}
                            </p>

                            <p class="text-sm leading-relaxed text-cafien-muted sm:text-base">
                                {{ props.product.description || 'Crafted fresh to order at our Cafien espresso bar.' }}
                            </p>
                        </div>

                        <div class="mt-8 border-t border-cafien-cream-deep pt-6">
                            <Link
                                :href="route('public.menu.index')"
                                class="inline-flex items-center gap-2 rounded-xl border border-cafien-cream-deep bg-cafien-cream/60 px-4 py-2.5 text-sm font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream"
                            >
                                <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                                Back to Menu
                            </Link>
                        </div>
                    </div>
                </div>
            </article>

            <!-- Related Items -->
            <section v-if="props.relatedProducts.length > 0" class="mt-14">
                <h2 class="text-xl font-bold text-cafien-espresso">More in {{ props.product.category?.name }}</h2>
                <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <ProductCard v-for="item in props.relatedProducts" :key="item.id" :product="item" />
                </div>
            </section>
        </div>
    </PublicLayout>
</template>
