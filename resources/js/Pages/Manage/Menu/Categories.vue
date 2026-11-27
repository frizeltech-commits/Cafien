<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { FolderOpen, Loader2, Pencil, Plus, Search, Trash2, X } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import type { Paginated } from '@/types';

interface ManagedCategory {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    is_active: boolean;
    sort_order: number;
    products_count: number;
}

const props = defineProps<{
    categories: Paginated<ManagedCategory>;
    filters: {
        search: string;
        status: string;
    };
}>();

const search = ref(props.filters.search);
const statusFilter = ref(props.filters.status);
const modalOpen = ref(false);
const editing = ref<ManagedCategory | null>(null);
const deleting = ref<ManagedCategory | null>(null);
const deletingBusy = ref(false);

const form = useForm({
    name: '',
    slug: '',
    description: '',
    is_active: true,
    sort_order: 0,
});

const applyFilters = () => {
    router.get(
        route('manage.categories.index'),
        {
            search: search.value.trim() || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    form.sort_order = 0;
    modalOpen.value = true;
};

const openEdit = (cat: ManagedCategory) => {
    editing.value = cat;
    form.clearErrors();
    form.name = cat.name;
    form.slug = cat.slug;
    form.description = cat.description ?? '';
    form.is_active = cat.is_active;
    form.sort_order = cat.sort_order;
    modalOpen.value = true;
};

const submitForm = () => {
    if (form.processing) return;

    if (editing.value) {
        form.put(route('manage.categories.update', editing.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    } else {
        form.post(route('manage.categories.store'), {
            preserveScroll: true,
            onSuccess: () => {
                modalOpen.value = false;
            },
        });
    }
};

const confirmDelete = () => {
    if (!deleting.value || deletingBusy.value) return;
    deletingBusy.value = true;
    router.delete(route('manage.categories.destroy', deleting.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingBusy.value = false;
            deleting.value = null;
        },
    });
};
</script>

<template>
    <Head title="Menu Categories" />

    <AdminLayout title="Menu Management" breadcrumb="Menu / Categories">
        <div class="mx-auto max-w-7xl space-y-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="inline-flex rounded-xl border border-cafien-cream-deep bg-cafien-offwhite p-1 self-start">
                    <Link
                        :href="route('manage.products.index')"
                        class="rounded-lg px-4 py-2 text-xs font-semibold text-cafien-muted transition hover:text-cafien-espresso"
                    >
                        Products
                    </Link>
                    <Link
                        :href="route('manage.categories.index')"
                        class="rounded-lg bg-cafien-espresso px-4 py-2 text-xs font-semibold text-cafien-offwhite"
                    >
                        Categories
                    </Link>
                </div>

                <button
                    type="button"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-cafien-espresso px-4 py-2.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm hover:bg-cafien-roast"
                    @click="openCreate"
                >
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    Add Category
                </button>
            </div>

            <form
                class="flex flex-col gap-3 rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-4 shadow-cafien-sm sm:flex-row sm:items-center"
                @submit.prevent="applyFilters"
            >
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-cafien-muted" aria-hidden="true" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search categories..."
                        class="w-full rounded-xl border border-cafien-cream-deep bg-cafien-cream/40 py-2 pl-10 pr-3 text-sm focus:border-cafien-caramel focus:bg-cafien-offwhite focus:outline-none"
                    />
                </div>
                <select
                    v-model="statusFilter"
                    aria-label="Filter status"
                    class="rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-sm"
                    @change="applyFilters"
                >
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <button type="submit" class="rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite hover:bg-cafien-roast">
                    Filter
                </button>
            </form>

            <div class="overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite shadow-cafien-sm">
                <div v-if="props.categories.data.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-cafien-cream-deep text-left text-sm">
                        <thead class="bg-cafien-cream/60 text-xs font-semibold uppercase tracking-wider text-cafien-muted">
                            <tr>
                                <th class="px-5 py-3.5">Category</th>
                                <th class="px-5 py-3.5">Products</th>
                                <th class="px-5 py-3.5">Order</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-cafien-cream-deep/70">
                            <tr v-for="cat in props.categories.data" :key="cat.id" class="hover:bg-cafien-cream/30">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-cafien-espresso">{{ cat.name }}</p>
                                    <p class="text-xs text-cafien-muted">/{{ cat.slug }}</p>
                                </td>
                                <td class="px-5 py-4 text-cafien-ink">{{ cat.products_count }}</td>
                                <td class="px-5 py-4 text-cafien-muted">{{ cat.sort_order }}</td>
                                <td class="px-5 py-4">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                        :class="
                                            cat.is_active
                                                ? 'bg-cafien-success-soft text-cafien-success'
                                                : 'bg-cafien-cream text-cafien-muted'
                                        "
                                    >
                                        {{ cat.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" class="rounded-lg p-2 text-cafien-roast hover:bg-cafien-cream" @click="openEdit(cat)">
                                            <Pencil class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                        <button type="button" class="rounded-lg p-2 text-cafien-danger hover:bg-cafien-danger-soft" @click="deleting = cat">
                                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-6 py-14 text-center">
                    <FolderOpen class="mx-auto h-8 w-8 text-cafien-muted" aria-hidden="true" />
                    <p class="mt-3 text-sm font-semibold text-cafien-espresso">No categories yet</p>
                </div>
            </div>
        </div>

        <!-- Category Modal -->
        <div v-if="modalOpen" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-cafien-espresso/60 backdrop-blur-[2px]" @click="!form.processing && (modalOpen = false)" />
            <div class="relative z-10 w-full max-w-md rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-lg">
                <div class="flex items-center justify-between border-b border-cafien-cream-deep pb-4">
                    <h2 class="text-lg font-bold text-cafien-espresso">{{ editing ? 'Edit Category' : 'Add Category' }}</h2>
                    <button type="button" class="rounded-lg p-1.5 text-cafien-muted hover:bg-cafien-cream" @click="modalOpen = false">
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="submitForm">
                    <div>
                        <label for="cat-name" class="block text-xs font-semibold text-cafien-ink">Name *</label>
                        <input
                            id="cat-name"
                            v-model="form.name"
                            type="text"
                            required
                            class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-cafien-danger">{{ form.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="cat-slug" class="block text-xs font-semibold text-cafien-ink">Slug (optional)</label>
                            <input
                                id="cat-slug"
                                v-model="form.slug"
                                type="text"
                                placeholder="auto-generated"
                                class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                            />
                            <p v-if="form.errors.slug" class="mt-1 text-xs text-cafien-danger">{{ form.errors.slug }}</p>
                        </div>
                        <div>
                            <label for="cat-order" class="block text-xs font-semibold text-cafien-ink">Sort Order</label>
                            <input
                                id="cat-order"
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                                class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label for="cat-desc" class="block text-xs font-semibold text-cafien-ink">Description</label>
                        <textarea
                            id="cat-desc"
                            v-model="form.description"
                            rows="3"
                            class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm focus:border-cafien-caramel focus:outline-none"
                        />
                    </div>

                    <label class="inline-flex items-center gap-2.5 text-sm text-cafien-ink">
                        <input v-model="form.is_active" type="checkbox" class="rounded border-cafien-cream-deep text-cafien-espresso" />
                        Active on public menu
                    </label>

                    <div class="flex justify-end gap-2.5 border-t border-cafien-cream-deep pt-4">
                        <button type="button" class="rounded-xl border border-cafien-cream-deep px-4 py-2 text-sm font-semibold text-cafien-espresso" @click="modalOpen = false">
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center gap-2 rounded-xl bg-cafien-espresso px-5 py-2 text-sm font-semibold text-cafien-offwhite hover:bg-cafien-roast disabled:opacity-55"
                        >
                            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                            <span>{{ editing ? 'Save Changes' : 'Create Category' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <ConfirmModal
            :open="Boolean(deleting)"
            title="Delete Category"
            :message="`Delete category ${deleting?.name ?? ''}? Categories with products cannot be removed.`"
            confirm-label="Delete Category"
            :processing="deletingBusy"
            @close="deleting = null"
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
