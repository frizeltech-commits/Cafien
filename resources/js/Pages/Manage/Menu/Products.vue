<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Coffee,
    Loader2,
    Pencil,
    Plus,
    Search,
    Trash2,
    Upload,
    X,
} from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import { formatRupiah } from '@/utils/format';
import type { Paginated } from '@/types';

interface CategoryOption {
    id: number;
    name: string;
    is_active: boolean;
}

interface ManagedProduct {
    id: number;
    category_id: number;
    name: string;
    slug: string;
    description: string | null;
    price: number;
    image_url: string | null;
    availability_status: 'available' | 'sold_out' | 'inactive';
    is_featured: boolean;
    category: {
        id: number;
        name: string;
        is_active: boolean;
    } | null;
}

const props = defineProps<{
    products: Paginated<ManagedProduct>;
    categories: CategoryOption[];
    filters: {
        search: string;
        category_id: string;
        status: string;
    };
}>();

const search = ref(props.filters.search);
const categoryFilter = ref(props.filters.category_id);
const statusFilter = ref(props.filters.status);

const modalOpen = ref(false);
const editingProduct = ref<ManagedProduct | null>(null);
const previewUrl = ref<string | null>(null);
const deletingProduct = ref<ManagedProduct | null>(null);
const deletingBusy = ref(false);

const form = useForm({
    category_id: '' as string | number,
    name: '',
    slug: '',
    description: '',
    price: '' as string | number,
    availability_status: 'available' as 'available' | 'sold_out' | 'inactive',
    is_featured: false,
    image: null as File | null,
    remove_image: false,
});

const revokePreview = () => {
    if (previewUrl.value && previewUrl.value.startsWith('blob:')) {
        URL.revokeObjectURL(previewUrl.value);
    }
    previewUrl.value = null;
};

onBeforeUnmount(revokePreview);

const applyFilters = () => {
    router.get(
        route('manage.products.index'),
        {
            search: search.value.trim() || undefined,
            category_id: categoryFilter.value || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

const resetFilters = () => {
    search.value = '';
    categoryFilter.value = '';
    statusFilter.value = '';
    applyFilters();
};

const openCreate = () => {
    editingProduct.value = null;
    revokePreview();
    form.reset();
    form.clearErrors();
    form.category_id = props.categories[0]?.id ?? '';
    form.availability_status = 'available';
    form.is_featured = false;
    form.image = null;
    form.remove_image = false;
    modalOpen.value = true;
};

const openEdit = (product: ManagedProduct) => {
    editingProduct.value = product;
    revokePreview();
    form.clearErrors();
    form.category_id = product.category_id;
    form.name = product.name;
    form.slug = product.slug;
    form.description = product.description ?? '';
    form.price = product.price;
    form.availability_status = product.availability_status;
    form.is_featured = product.is_featured;
    form.image = null;
    form.remove_image = false;
    previewUrl.value = product.image_url;
    modalOpen.value = true;
};

const closeModal = () => {
    if (form.processing) return;
    modalOpen.value = false;
    revokePreview();
};

const handleFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    revokePreview();
    form.image = file;
    form.remove_image = false;
    if (file) {
        previewUrl.value = URL.createObjectURL(file);
    } else if (editingProduct.value?.image_url) {
        previewUrl.value = editingProduct.value.image_url;
    }
};

const submitForm = () => {
    if (form.processing) return;

    if (editingProduct.value) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(route('manage.products.update', editingProduct.value.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
                revokePreview();
            },
        });
    } else {
        form.transform((data) => data).post(route('manage.products.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
                revokePreview();
            },
        });
    }
};

const quickChangeStatus = (product: ManagedProduct, nextStatus: string) => {
    router.patch(
        route('manage.products.status', product.id),
        { availability_status: nextStatus },
        { preserveScroll: true }
    );
};

const confirmDelete = () => {
    if (!deletingProduct.value || deletingBusy.value) return;
    deletingBusy.value = true;
    router.delete(route('manage.products.destroy', deletingProduct.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingBusy.value = false;
            deletingProduct.value = null;
        },
    });
};
</script>

<template>
    <Head title="Menu Management" />

    <AdminLayout title="Menu Management" breadcrumb="Menu / Products">
        <div class="mx-auto max-w-7xl space-y-6">
            <!-- Sub-Navigation Tabs -->
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="inline-flex rounded-xl border border-cafien-cream-deep bg-cafien-offwhite p-1 self-start">
                    <Link
                        :href="route('manage.products.index')"
                        class="rounded-lg bg-cafien-espresso px-4 py-2 text-xs font-semibold text-cafien-offwhite"
                    >
                        Products
                    </Link>
                    <Link
                        :href="route('manage.categories.index')"
                        class="rounded-lg px-4 py-2 text-xs font-semibold text-cafien-muted transition hover:text-cafien-espresso"
                    >
                        Categories
                    </Link>
                </div>

                <button
                    type="button"
                    :disabled="props.categories.length === 0"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-cafien-espresso px-4 py-2.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast disabled:cursor-not-allowed disabled:opacity-50"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    Add Product
                </button>
            </div>

            <!-- Warning if no categories -->
            <div
                v-if="props.categories.length === 0"
                class="rounded-xl border border-cafien-warning/30 bg-cafien-warning-soft px-4 py-3 text-sm text-cafien-warning"
            >
                Create at least one category in the
                <Link :href="route('manage.categories.index')" class="font-semibold underline">Categories</Link>
                tab before adding products.
            </div>

            <!-- Search & Filters -->
            <form
                class="flex flex-col gap-3 rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 shadow-cafien-sm md:flex-row md:items-center"
                @submit.prevent="applyFilters"
            >
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-cafien-muted" aria-hidden="true" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search products..."
                        class="w-full rounded-xl border border-cafien-cream-deep bg-cafien-cream/40 py-2 pl-10 pr-3 text-sm text-cafien-ink focus:border-cafien-caramel focus:bg-cafien-offwhite focus:outline-none focus:ring-2 focus:ring-cafien-caramel/25"
                    />
                </div>

                <select
                    v-model="categoryFilter"
                    aria-label="Filter by category"
                    class="rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-sm text-cafien-ink focus:border-cafien-caramel focus:outline-none"
                    @change="applyFilters"
                >
                    <option value="">All Categories</option>
                    <option v-for="cat in props.categories" :key="cat.id" :value="String(cat.id)">
                        {{ cat.name }}
                    </option>
                </select>

                <select
                    v-model="statusFilter"
                    aria-label="Filter by availability"
                    class="rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-sm text-cafien-ink focus:border-cafien-caramel focus:outline-none"
                    @change="applyFilters"
                >
                    <option value="">All Status</option>
                    <option value="available">Available</option>
                    <option value="sold_out">Sold Out</option>
                    <option value="inactive">Inactive</option>
                </select>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite hover:bg-cafien-roast"
                    >
                        Filter
                    </button>
                    <button
                        v-if="search || categoryFilter || statusFilter"
                        type="button"
                        class="rounded-xl border border-cafien-cream-deep px-3 py-2 text-sm text-cafien-muted hover:bg-cafien-cream"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </div>
            </form>

            <!-- Product Table -->
            <div class="overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite shadow-cafien-sm">
                <div v-if="props.products.data.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-cafien-cream-deep text-left text-sm">
                        <thead class="bg-cafien-cream/60 text-xs font-semibold uppercase tracking-wider text-cafien-muted">
                            <tr>
                                <th class="px-5 py-3.5">Product</th>
                                <th class="px-5 py-3.5">Category</th>
                                <th class="px-5 py-3.5">Price</th>
                                <th class="px-5 py-3.5">Availability</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-cafien-cream-deep/70">
                            <tr v-for="product in props.products.data" :key="product.id" class="hover:bg-cafien-cream/30">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3.5">
                                        <div class="h-12 w-12 shrink-0 overflow-hidden rounded-xl border border-cafien-cream-deep bg-cafien-cream flex items-center justify-center">
                                            <img
                                                v-if="product.image_url"
                                                :src="product.image_url"
                                                :alt="product.name"
                                                class="h-full w-full object-cover"
                                            />
                                            <Coffee v-else class="h-5 w-5 text-cafien-muted" aria-hidden="true" />
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <p class="truncate font-semibold text-cafien-espresso">{{ product.name }}</p>
                                                <span
                                                    v-if="product.is_featured"
                                                    class="rounded-full bg-cafien-caramel/15 px-2 py-0.5 text-[10px] font-semibold text-cafien-caramel-dark"
                                                >
                                                    Featured
                                                </span>
                                            </div>
                                            <p class="truncate text-xs text-cafien-muted">/{{ product.slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-cafien-ink">
                                    {{ product.category?.name ?? '—' }}
                                </td>
                                <td class="px-5 py-4 font-semibold text-cafien-espresso">
                                    {{ formatRupiah(product.price) }}
                                </td>
                                <td class="px-5 py-4">
                                    <select
                                        :value="product.availability_status"
                                        :aria-label="`Change availability for ${product.name}`"
                                        class="rounded-lg border px-2.5 py-1 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-cafien-caramel/30"
                                        :class="{
                                            'border-cafien-success/30 bg-cafien-success-soft text-cafien-success':
                                                product.availability_status === 'available',
                                            'border-cafien-warning/30 bg-cafien-warning-soft text-cafien-warning':
                                                product.availability_status === 'sold_out',
                                            'border-cafien-cream-deep bg-cafien-cream text-cafien-muted':
                                                product.availability_status === 'inactive',
                                        }"
                                        @change="quickChangeStatus(product, ($event.target as HTMLSelectElement).value)"
                                    >
                                        <option value="available">Available</option>
                                        <option value="sold_out">Sold Out</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            :aria-label="`Edit ${product.name}`"
                                            class="rounded-lg p-2 text-cafien-roast transition hover:bg-cafien-cream"
                                            @click="openEdit(product)"
                                        >
                                            <Pencil class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                        <button
                                            type="button"
                                            :aria-label="`Delete ${product.name}`"
                                            class="rounded-lg p-2 text-cafien-danger transition hover:bg-cafien-danger-soft"
                                            @click="deletingProduct = product"
                                        >
                                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-6 py-14 text-center">
                    <Coffee class="mx-auto h-8 w-8 text-cafien-muted" aria-hidden="true" />
                    <p class="mt-3 text-sm font-semibold text-cafien-espresso">No products found</p>
                    <p class="mt-1 text-xs text-cafien-muted">Add your first menu item or adjust your filters.</p>
                </div>

                <!-- Pagination -->
                <div
                    v-if="props.products.last_page > 1"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-cafien-cream-deep px-5 py-3.5 text-xs text-cafien-muted"
                >
                    <span>Showing {{ props.products.from }}–{{ props.products.to }} of {{ props.products.total }}</span>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, idx) in props.products.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="rounded-lg px-3 py-1.5 font-semibold"
                                :class="
                                    link.active
                                        ? 'bg-cafien-espresso text-cafien-offwhite'
                                        : 'border border-cafien-cream-deep bg-cafien-offwhite text-cafien-espresso hover:bg-cafien-cream'
                                "
                            >
                                <span v-html="link.label" />
                            </Link>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create / Edit Product Modal -->
        <div
            v-if="modalOpen"
            role="dialog"
            aria-modal="true"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div class="fixed inset-0 bg-cafien-espresso/60 backdrop-blur-[2px]" @click="closeModal" />
            <div class="relative z-10 max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-lg">
                <div class="flex items-center justify-between border-b border-cafien-cream-deep pb-4">
                    <h2 class="text-lg font-bold text-cafien-espresso">
                        {{ editingProduct ? 'Edit Product' : 'Add New Product' }}
                    </h2>
                    <button type="button" class="rounded-lg p-1.5 text-cafien-muted hover:bg-cafien-cream" @click="closeModal">
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="submitForm">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="prod-name" class="block text-xs font-semibold text-cafien-ink">Name *</label>
                            <input
                                id="prod-name"
                                v-model="form.name"
                                type="text"
                                required
                                class="mt-1 w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none focus:ring-2 focus:ring-cafien-caramel/25"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-cafien-danger">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label for="prod-category" class="block text-xs font-semibold text-cafien-ink">Category *</label>
                            <select
                                id="prod-category"
                                v-model="form.category_id"
                                required
                                class="mt-1 w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                            >
                                <option v-for="cat in props.categories" :key="cat.id" :value="cat.id">
                                    {{ cat.name }}
                                </option>
                            </select>
                            <p v-if="form.errors.category_id" class="mt-1 text-xs text-cafien-danger">{{ form.errors.category_id }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="prod-price" class="block text-xs font-semibold text-cafien-ink">Price (IDR) *</label>
                            <input
                                id="prod-price"
                                v-model="form.price"
                                type="number"
                                min="0"
                                step="100"
                                required
                                class="mt-1 w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                            />
                            <p v-if="form.errors.price" class="mt-1 text-xs text-cafien-danger">{{ form.errors.price }}</p>
                        </div>

                        <div>
                            <label for="prod-status" class="block text-xs font-semibold text-cafien-ink">Availability *</label>
                            <select
                                id="prod-status"
                                v-model="form.availability_status"
                                class="mt-1 w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                            >
                                <option value="available">Available</option>
                                <option value="sold_out">Sold Out</option>
                                <option value="inactive">Inactive</option>
                            </select>
                            <p v-if="form.errors.availability_status" class="mt-1 text-xs text-cafien-danger">{{ form.errors.availability_status }}</p>
                        </div>

                        <div>
                            <label for="prod-slug" class="block text-xs font-semibold text-cafien-ink">Slug (optional)</label>
                            <input
                                id="prod-slug"
                                v-model="form.slug"
                                type="text"
                                placeholder="auto-generated"
                                class="mt-1 w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                            />
                            <p v-if="form.errors.slug" class="mt-1 text-xs text-cafien-danger">{{ form.errors.slug }}</p>
                        </div>
                    </div>

                    <div>
                        <label for="prod-desc" class="block text-xs font-semibold text-cafien-ink">Description</label>
                        <textarea
                            id="prod-desc"
                            v-model="form.description"
                            rows="3"
                            class="mt-1 w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                        />
                        <p v-if="form.errors.description" class="mt-1 text-xs text-cafien-danger">{{ form.errors.description }}</p>
                    </div>

                    <!-- Image Upload & Preview -->
                    <div class="rounded-xl border border-cafien-cream-deep bg-cafien-cream/40 p-4">
                        <label for="prod-image" class="block text-xs font-semibold text-cafien-ink">
                            Product Image (JPG, PNG, WebP &middot; max 2MB)
                        </label>
                        <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center">
                            <div class="h-20 w-20 shrink-0 overflow-hidden rounded-xl border border-cafien-cream-deep bg-cafien-offwhite flex items-center justify-center">
                                <img v-if="previewUrl && !form.remove_image" :src="previewUrl" alt="Preview" class="h-full w-full object-cover" />
                                <Upload v-else class="h-5 w-5 text-cafien-muted" aria-hidden="true" />
                            </div>
                            <div class="flex-1 space-y-2">
                                <input
                                    id="prod-image"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="block w-full text-xs text-cafien-muted file:mr-3 file:rounded-lg file:border-0 file:bg-cafien-espresso file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-cafien-offwhite hover:file:bg-cafien-roast"
                                    @change="handleFileChange"
                                />
                                <label
                                    v-if="editingProduct?.image_url && !form.image"
                                    class="inline-flex items-center gap-2 text-xs text-cafien-muted"
                                >
                                    <input v-model="form.remove_image" type="checkbox" class="rounded border-cafien-cream-deep text-cafien-espresso" />
                                    Remove existing image
                                </label>
                            </div>
                        </div>
                        <p v-if="form.errors.image" class="mt-2 text-xs text-cafien-danger">{{ form.errors.image }}</p>
                    </div>

                    <label class="inline-flex items-center gap-2.5 text-sm text-cafien-ink">
                        <input v-model="form.is_featured" type="checkbox" class="rounded border-cafien-cream-deep text-cafien-espresso" />
                        Feature on Homepage (Popular Menu)
                    </label>

                    <div class="flex items-center justify-end gap-2.5 border-t border-cafien-cream-deep pt-4">
                        <button
                            type="button"
                            class="rounded-xl border border-cafien-cream-deep px-4 py-2.5 text-sm font-semibold text-cafien-espresso hover:bg-cafien-cream"
                            @click="closeModal"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center gap-2 rounded-xl bg-cafien-espresso px-5 py-2.5 text-sm font-semibold text-cafien-offwhite hover:bg-cafien-roast disabled:opacity-55"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                            <span>{{ form.processing ? 'Saving...' : editingProduct ? 'Save Changes' : 'Create Product' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <ConfirmModal
            :open="Boolean(deletingProduct)"
            title="Delete Product"
            :message="`Are you sure you want to permanently delete ${deletingProduct?.name ?? 'this product'}?`"
            confirm-label="Delete Product"
            :processing="deletingBusy"
            @close="deletingProduct = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
