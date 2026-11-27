<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Loader2, Search, UserPlus, Users, X } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import RoleBadge from '@/Components/RoleBadge.vue';
import type { Paginated, UserRoleSlug } from '@/types';

interface ManagedUserRow {
    id: number;
    name: string;
    email: string;
    role: UserRoleSlug | null;
    role_label: string;
    created_at: string | null;
    is_self: boolean;
    can_edit_role: boolean;
}

interface RoleOption {
    slug: UserRoleSlug;
    label: string;
}

const props = defineProps<{
    users: Paginated<ManagedUserRow>;
    filters: {
        search: string;
        role: string;
    };
    assignableRoles: RoleOption[];
    allRoles: RoleOption[];
    isOwner: boolean;
}>();

const search = ref(props.filters.search);
const roleFilter = ref(props.filters.role);
const modalOpen = ref(false);

const createForm = useForm({
    name: '',
    email: '',
    password: '',
    role: (props.assignableRoles[0]?.slug ?? 'staff') as UserRoleSlug,
});

const applyFilters = () => {
    router.get(
        route('manage.users.index'),
        {
            search: search.value.trim() || undefined,
            role: roleFilter.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

const openCreateModal = () => {
    createForm.reset();
    createForm.clearErrors();
    createForm.role = (props.assignableRoles.find((r) => r.slug === 'staff')?.slug ??
        props.assignableRoles[0]?.slug ??
        'customer') as UserRoleSlug;
    modalOpen.value = true;
};

const submitCreate = () => {
    if (createForm.processing) return;
    createForm.post(route('manage.users.store'), {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
        },
    });
};

const changeUserRole = (user: ManagedUserRow, nextRole: string) => {
    if (!nextRole || nextRole === user.role) return;
    router.patch(
        route('manage.users.role', user.id),
        { role: nextRole },
        { preserveScroll: true }
    );
};

const handleKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && modalOpen.value && !createForm.processing) {
        modalOpen.value = false;
    }
};

onMounted(() => window.addEventListener('keydown', handleKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <Head title="Users & Role Management" />

    <AdminLayout title="Users & Role Management" breadcrumb="Users & Roles">
        <div class="mx-auto max-w-7xl space-y-6">
            <!-- Top Filter & Create Bar -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center" @submit.prevent="applyFilters">
                    <div class="relative max-w-md flex-1">
                        <Search
                            class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-cafien-muted"
                            aria-hidden="true"
                        />
                        <input
                            v-model="search"
                            type="search"
                            aria-label="Search users by name or email"
                            placeholder="Search name or email..."
                            class="min-h-[44px] w-full rounded-xl border border-cafien-cream-deep bg-cafien-offwhite py-2 pl-10 pr-3 text-sm focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        />
                    </div>
                    <select
                        v-model="roleFilter"
                        aria-label="Filter by role"
                        class="min-h-[44px] rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-2 text-sm focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        @change="applyFilters"
                    >
                        <option value="">All Roles</option>
                        <option v-for="r in props.allRoles" :key="r.slug" :value="r.slug">{{ r.label }}</option>
                    </select>
                    <button
                        type="submit"
                        class="min-h-[44px] rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    >
                        Filter
                    </button>
                </form>

                <button
                    type="button"
                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-cafien-espresso px-4 py-2 text-sm font-semibold text-cafien-offwhite transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                    @click="openCreateModal"
                >
                    <UserPlus class="h-4 w-4" aria-hidden="true" />
                    <span>Add Account</span>
                </button>
            </div>

            <!-- Role Governance Policy Note -->
            <p class="text-xs text-cafien-muted">
                {{
                    props.isOwner
                        ? 'Owner governance: you can assign any role. Cafien always protects the final Owner account from demotion.'
                        : 'Admin governance: you can create and manage Staff and Customer accounts. Owner and Admin roles are managed by the Owner.'
                }}
            </p>

            <!-- Users Directory Table -->
            <div class="overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite">
                <div v-if="props.users.data.length > 0" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-cafien-cream-deep text-left text-sm">
                        <thead class="bg-cafien-cream/60 text-xs font-semibold text-cafien-muted">
                            <tr>
                                <th class="px-5 py-3.5">Account</th>
                                <th class="px-5 py-3.5">Current Role</th>
                                <th class="px-5 py-3.5 text-right">Role Assignment</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-cafien-cream-deep/70">
                            <tr v-for="item in props.users.data" :key="item.id" class="hover:bg-cafien-cream/30">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <p class="font-bold text-cafien-espresso">{{ item.name }}</p>
                                        <span
                                            v-if="item.is_self"
                                            class="rounded-md bg-cafien-cream px-2 py-0.5 text-[11px] font-semibold text-cafien-roast"
                                        >
                                            You
                                        </span>
                                    </div>
                                    <p class="text-xs text-cafien-muted">{{ item.email }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <RoleBadge :role="item.role" :label="item.role_label" />
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <select
                                        v-if="item.can_edit_role && !item.is_self"
                                        :value="item.role ?? ''"
                                        :aria-label="`Change role for ${item.name}`"
                                        class="min-h-[40px] rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3 py-1.5 text-xs font-semibold text-cafien-espresso focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                                        @change="changeUserRole(item, ($event.target as HTMLSelectElement).value)"
                                    >
                                        <option v-for="opt in props.assignableRoles" :key="opt.slug" :value="opt.slug">
                                            {{ opt.label }}
                                        </option>
                                    </select>
                                    <span v-else class="text-xs text-cafien-muted">
                                        {{ item.is_self ? 'Active session' : 'Protected' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="px-6 py-14 text-center">
                    <Users class="mx-auto h-8 w-8 text-cafien-muted" aria-hidden="true" />
                    <p class="mt-3 text-sm font-semibold text-cafien-espresso">No accounts match this filter</p>
                </div>

                <div
                    v-if="props.users.last_page > 1"
                    class="flex items-center justify-between border-t border-cafien-cream-deep px-5 py-3.5 text-xs text-cafien-muted"
                >
                    <span>Showing {{ props.users.from }} to {{ props.users.to }} of {{ props.users.total }}</span>
                    <div class="flex gap-1">
                        <template v-for="(link, idx) in props.users.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="rounded-lg px-3 py-1.5 font-semibold"
                                :class="
                                    link.active
                                        ? 'bg-cafien-espresso text-cafien-offwhite'
                                        : 'border border-cafien-cream-deep bg-cafien-offwhite text-cafien-espresso'
                                "
                            >
                                <span v-html="link.label" />
                            </Link>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Account Modal -->
        <div
            v-if="modalOpen"
            role="dialog"
            aria-modal="true"
            aria-labelledby="create-user-title"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div
                class="fixed inset-0 bg-cafien-espresso/60 backdrop-blur-[2px]"
                aria-hidden="true"
                @click="!createForm.processing && (modalOpen = false)"
            />
            <div class="relative z-10 w-full max-w-md rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-lg">
                <div class="flex items-center justify-between border-b border-cafien-cream-deep pb-4">
                    <h2 id="create-user-title" class="text-lg font-bold text-cafien-espresso">Create User Account</h2>
                    <button
                        type="button"
                        aria-label="Close dialog"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-cafien-muted hover:bg-cafien-cream"
                        @click="modalOpen = false"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="submitCreate">
                    <div>
                        <label for="new-user-name" class="block text-xs font-semibold text-cafien-ink">Full Name *</label>
                        <input
                            id="new-user-name"
                            v-model="createForm.name"
                            type="text"
                            required
                            placeholder="Your team member name"
                            class="mt-1 min-h-[44px] w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2 text-sm focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        />
                        <p v-if="createForm.errors.name" class="mt-1 text-xs text-cafien-danger">{{ createForm.errors.name }}</p>
                    </div>

                    <div>
                        <label for="new-user-email" class="block text-xs font-semibold text-cafien-ink">Email Address *</label>
                        <input
                            id="new-user-email"
                            v-model="createForm.email"
                            type="email"
                            required
                            placeholder="email@example.com"
                            class="mt-1 min-h-[44px] w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2 text-sm focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        />
                        <p v-if="createForm.errors.email" class="mt-1 text-xs text-cafien-danger">{{ createForm.errors.email }}</p>
                    </div>

                    <div>
                        <label for="new-user-password" class="block text-xs font-semibold text-cafien-ink">Temporary Password *</label>
                        <input
                            id="new-user-password"
                            v-model="createForm.password"
                            type="password"
                            required
                            autocomplete="new-password"
                            class="mt-1 min-h-[44px] w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2 text-sm focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        />
                        <p v-if="createForm.errors.password" class="mt-1 text-xs text-cafien-danger">{{ createForm.errors.password }}</p>
                    </div>

                    <div>
                        <label for="new-user-role" class="block text-xs font-semibold text-cafien-ink">Assigned Role *</label>
                        <select
                            id="new-user-role"
                            v-model="createForm.role"
                            class="mt-1 min-h-[44px] w-full rounded-xl border border-cafien-cream-deep px-3 py-2 text-sm focus:border-cafien-caramel focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel"
                        >
                            <option v-for="opt in props.assignableRoles" :key="opt.slug" :value="opt.slug">
                                {{ opt.label }}
                            </option>
                        </select>
                        <p v-if="createForm.errors.role" class="mt-1 text-xs text-cafien-danger">{{ createForm.errors.role }}</p>
                    </div>

                    <div class="flex justify-end gap-2.5 border-t border-cafien-cream-deep pt-4">
                        <button
                            type="button"
                            class="min-h-[44px] rounded-xl border border-cafien-cream-deep px-4 py-2 text-sm font-semibold text-cafien-espresso hover:bg-cafien-cream"
                            @click="modalOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-cafien-espresso px-5 py-2 text-sm font-semibold text-cafien-offwhite hover:bg-cafien-roast disabled:opacity-55"
                        >
                            <Loader2 v-if="createForm.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                            <span>Create Account</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
