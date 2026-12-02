<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Coffee, Search, X } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import type { Paginated, PublicCategory, PublicProduct } from '@/types';

const props = defineProps<{
    categories: PublicCategory[];
    products: Paginated<PublicProduct>;
    filters: {
        category: string;
        search: string;
        availability: string;
    };
}>();

const searchInput = ref(props.filters.search);
const selectedCategory = ref(props.filters.category);
const selectedAvailability = ref(props.filters.availability);

const applyFilters = () => {
    router.get(
        route('public.menu.index'),
        {
            category: selectedCategory.value || undefined,
            search: searchInput.value.trim() || undefined,
            availability: selectedAvailability.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const selectCategory = (slug: string) => {
    selectedCategory.value = slug;
    applyFilters();
};

const clearFilters = () => {
    searchInput.value = '';
    selectedCategory.value = '';
    selectedAvailability.value = '';
    applyFilters();
};

const hasActiveFilters = () =>
    Boolean(selectedCategory.value || searchInput.value.trim() || selectedAvailability.value);
</script>

<template>
    <Head title="Menu" />

    <PublicLayout>
        <!-- Header -->
        <section class="border-b border-cafien-cream-deep bg-cafien-offwhite">
            <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold uppercase tracking-wider text-cafien-caramel-dark">
                    Cafien Menu
                </p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight text-cafien-espresso sm:text-4xl">
                    Crafted Drinks &amp; Artisan Bakes
                </h1>
                <p class="mt-2 max-w-2xl text-sm text-cafien-muted">
                    Explore our espresso bar, hand-poured single origins, botanical teas, and daily baked pastries.
                </p>

                <!-- Search & Availability Filter -->
                <form
                    class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center"
                    @submit.prevent="applyFilters"
                >
                    <div class="relative flex-1">
                        <Search
                            class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-cafien-muted"
                            aria-hidden="true"
                        />
                        <input
                            v-model="searchInput"
                            type="search"
                            aria-label="Search menu items"
                            placeholder="Search coffee, matcha, pastry..."
                            class="w-full rounded-xl border border-cafien-cream-deep bg-cafien-cream/40 py-2.5 pl-10 pr-4 text-sm text-cafien-ink placeholder:text-cafien-muted focus:border-cafien-caramel focus:bg-cafien-offwhite focus:outline-none focus:ring-2 focus:ring-cafien-caramel/25"
                        />
                    </div>

                    <select
                        v-model="selectedAvailability"
                        aria-label="Filter by availability"
                        class="rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2.5 text-sm text-cafien-ink focus:border-cafien-caramel focus:outline-none focus:ring-2 focus:ring-cafien-caramel/25"
                        @change="applyFilters"
                    >
                        <option value="">All Status</option>
                        <option value="available">Available Only</option>
                        <option value="sold_out">Sold Out</option>
                    </select>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-xl bg-cafien-espresso px-5 py-2.5 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    >
                        Search
                    </button>

                    <button
                        v-if="hasActiveFilters()"
                        type="button"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-cafien-cream-deep px-4 py-2.5 text-sm font-medium text-cafien-muted transition hover:bg-cafien-cream hover:text-cafien-espresso"
                        @click="clearFilters"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                        Reset
                    </button>
                </form>

                <!-- Category Filter Pills -->
                <div class="mt-5 flex flex-wrap items-center gap-2" role="tablist" aria-label="Menu categories">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="selectedCategory === ''"
                        class="rounded-full px-4 py-1.5 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        :class="
                            selectedCategory === ''
                                ? 'bg-cafien-espresso text-cafien-offwhite'
                                : 'border border-cafien-cream-deep bg-cafien-offwhite text-cafien-ink hover:border-cafien-caramel'
                        "
                        @click="selectCategory('')"
                    >
                        All Categories
                    </button>
                    <button
                        v-for="cat in props.categories"
                        :key="cat.id"
                        type="button"
                        role="tab"
                        :aria-selected="selectedCategory === cat.slug"
                        class="rounded-full px-4 py-1.5 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        :class="
                            selectedCategory === cat.slug
                                ? 'bg-cafien-espresso text-cafien-offwhite'
                                : 'border border-cafien-cream-deep bg-cafien-offwhite text-cafien-ink hover:border-cafien-caramel'
                        "
                        @click="selectCategory(cat.slug)"
                    >
                        {{ cat.name }}
                        <span v-if="cat.products_count !== undefined" class="ml-1 opacity-70">
                            ({{ cat.products_count }})
                        </span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Product Grid -->
        <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
            <div v-if="props.products.data.length > 0">
                <p class="mb-5 text-xs text-cafien-muted">
                    Showing {{ props.products.from }}–{{ props.products.to }} of {{ props.products.total }} items
                </p>

                <TransitionGroup
                    name="cafien-grid"
                    tag="div"
                    class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <ProductCard v-for="product in props.products.data" :key="product.id" :product="product" />
                </TransitionGroup>

                <!-- Pagination -->
                <nav
                    v-if="props.products.last_page > 1"
                    aria-label="Menu pagination"
                    class="mt-10 flex flex-wrap items-center justify-center gap-1.5"
                >
                    <template v-for="(link, index) in props.products.links" :key="index">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="rounded-xl px-3.5 py-2 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                            :class="
                                link.active
                                    ? 'bg-cafien-espresso text-cafien-offwhite'
                                    : 'border border-cafien-cream-deep bg-cafien-offwhite text-cafien-espresso hover:border-cafien-caramel'
                            "
                        >
                            <span v-html="link.label" />
                        </Link>
                        <span
                            v-else
                            class="rounded-xl border border-cafien-cream-deep/60 px-3.5 py-2 text-xs text-cafien-muted/60"
                            v-html="link.label"
                        />
                    </template>
                </nav>
            </div>

            <!-- Empty State -->
            <div
                v-else
                class="rounded-2xl border border-dashed border-cafien-cream-deep bg-cafien-offwhite px-6 py-16 text-center"
            >
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-cafien-cream text-cafien-caramel-dark">
                    <Coffee class="h-6 w-6" aria-hidden="true" />
                </div>
                <h2 class="mt-4 text-base font-bold text-cafien-espresso">No menu items found</h2>
                <p class="mt-1.5 text-sm text-cafien-muted">
                    {{
                        hasActiveFilters()
                            ? 'Try adjusting your search keywords or selected category.'
                            : 'Menu products have not been added yet.'
                    }}
                </p>
                <button
                    v-if="hasActiveFilters()"
                    type="button"
                    class="mt-5 inline-flex items-center rounded-xl bg-cafien-espresso px-4 py-2 text-xs font-semibold text-cafien-offwhite hover:bg-cafien-roast"
                    @click="clearFilters"
                >
                    Clear filters
                </button>
            </div>
        </section>
    </PublicLayout>
</template>
