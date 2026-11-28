<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Clock, Image as ImageIcon, Loader2, Save, Settings as SettingsIcon, Trash2, Upload } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';

interface EditableHour {
    id: number;
    day_of_week: number;
    day_name: string;
    open_time: string;
    close_time: string;
    is_closed: boolean;
}

interface ManagedGallery {
    id: number;
    title: string;
    caption: string | null;
    image_url: string | null;
    is_active: boolean;
    sort_order: number;
}

const props = defineProps<{
    settings: Record<string, string | null>;
    operatingHours: EditableHour[];
    galleries: ManagedGallery[];
    timezones: string[];
}>();

const activeTab = ref<'general' | 'hours' | 'gallery'>('general');
const deletingGallery = ref<ManagedGallery | null>(null);
const deletingBusy = ref(false);
const galleryPreview = ref<string | null>(null);

const settingsForm = useForm({
    shop_name: props.settings.shop_name ?? 'Cafien',
    shop_tagline: props.settings.shop_tagline ?? '',
    shop_description: props.settings.shop_description ?? '',
    shop_story: props.settings.shop_story ?? '',
    shop_address: props.settings.shop_address ?? '',
    shop_phone: props.settings.shop_phone ?? '',
    shop_email: props.settings.shop_email ?? '',
    shop_instagram: props.settings.shop_instagram ?? '',
    shop_map_embed_url: props.settings.shop_map_embed_url ?? '',
    shop_timezone: props.settings.shop_timezone ?? 'Asia/Jakarta',
    crowd_quiet_max: Number(props.settings.crowd_quiet_max ?? 30),
    crowd_normal_max: Number(props.settings.crowd_normal_max ?? 70),
    public_live_video_enabled: ['1', 'true', 'yes', 'on'].includes(
        String(props.settings.public_live_video_enabled ?? '1').toLowerCase()
    ),
    reservation_pending_timeout_minutes: Number(props.settings.reservation_pending_timeout_minutes ?? 30),
    reservation_default_duration_minutes: Number(props.settings.reservation_default_duration_minutes ?? 90),
});

const hoursForm = useForm({
    hours: props.operatingHours.map((h) => ({
        day_of_week: h.day_of_week,
        day_name: h.day_name,
        open_time: h.open_time || '07:00',
        close_time: h.close_time || '22:00',
        is_closed: h.is_closed,
    })),
});

const galleryForm = useForm({
    title: '',
    caption: '',
    image: null as File | null,
    is_active: true,
    sort_order: 0,
});

const logoForm = useForm<{ logo: File | null }>({
    logo: null,
});

const onLogoFile = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    if (!file) return;
    logoForm.logo = file;
    logoForm.post(route('manage.settings.logo.upload'), {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            logoForm.reset();
        },
    });
};

const removeLogo = () => {
    router.delete(route('manage.settings.logo.destroy'), { preserveScroll: true });
};

const revokePreview = () => {
    if (galleryPreview.value && galleryPreview.value.startsWith('blob:')) {
        URL.revokeObjectURL(galleryPreview.value);
    }
    galleryPreview.value = null;
};

onBeforeUnmount(revokePreview);

const saveSettings = () => {
    if (settingsForm.processing) return;
    settingsForm.put(route('manage.settings.update'), { preserveScroll: true });
};

const saveHours = () => {
    if (hoursForm.processing) return;
    hoursForm.put(route('manage.operating-hours.update'), { preserveScroll: true });
};

const onGalleryFile = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    revokePreview();
    galleryForm.image = file;
    if (file) {
        galleryPreview.value = URL.createObjectURL(file);
    }
};

const uploadGallery = () => {
    if (galleryForm.processing) return;
    galleryForm.post(route('manage.galleries.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            galleryForm.reset();
            galleryForm.is_active = true;
            revokePreview();
        },
    });
};

const toggleGalleryActive = (item: ManagedGallery) => {
    router.patch(
        route('manage.galleries.update', item.id),
        {
            title: item.title,
            caption: item.caption,
            is_active: !item.is_active,
            sort_order: item.sort_order,
        },
        { preserveScroll: true }
    );
};

const confirmDeleteGallery = () => {
    if (!deletingGallery.value || deletingBusy.value) return;
    deletingBusy.value = true;
    router.delete(route('manage.galleries.destroy', deletingGallery.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingBusy.value = false;
            deletingGallery.value = null;
        },
    });
};
</script>

<template>
    <Head title="Coffee Shop Settings" />

    <AdminLayout title="Coffee Shop Settings" breadcrumb="Settings">
        <div class="mx-auto max-w-5xl space-y-6">
            <!-- Tabs -->
            <div class="inline-flex flex-wrap gap-1 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite p-1">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-semibold transition"
                    :class="activeTab === 'general' ? 'bg-cafien-espresso text-cafien-offwhite' : 'text-cafien-muted hover:text-cafien-espresso'"
                    @click="activeTab = 'general'"
                >
                    <SettingsIcon class="h-3.5 w-3.5" aria-hidden="true" />
                    General &amp; Rules
                </button>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-semibold transition"
                    :class="activeTab === 'hours' ? 'bg-cafien-espresso text-cafien-offwhite' : 'text-cafien-muted hover:text-cafien-espresso'"
                    @click="activeTab = 'hours'"
                >
                    <Clock class="h-3.5 w-3.5" aria-hidden="true" />
                    Operating Hours
                </button>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-semibold transition"
                    :class="activeTab === 'gallery' ? 'bg-cafien-espresso text-cafien-offwhite' : 'text-cafien-muted hover:text-cafien-espresso'"
                    @click="activeTab = 'gallery'"
                >
                    <ImageIcon class="h-3.5 w-3.5" aria-hidden="true" />
                    Gallery ({{ props.galleries.length }})
                </button>
            </div>

            <!-- Tab 1: General, Contact & Operational Rules -->
            <form
                v-if="activeTab === 'general'"
                class="space-y-6"
                @submit.prevent="saveSettings"
            >
                <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm space-y-4">
                    <h2 class="text-base font-bold text-cafien-espresso">Brand Identity</h2>

                    <!-- Brand Logo Upload -->
                    <div class="flex flex-col gap-4 rounded-xl border border-cafien-cream-deep bg-cafien-cream/40 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3.5">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-cafien-cream-deep bg-cafien-offwhite">
                                <img
                                    v-if="props.settings.shop_logo_url"
                                    :src="props.settings.shop_logo_url"
                                    alt="Cafien custom brand logo"
                                    width="56"
                                    height="56"
                                    class="h-full w-full object-contain p-1"
                                />
                                <span v-else class="text-xs font-bold text-cafien-espresso">LOGO</span>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-cafien-espresso">Coffee Shop Logo</p>
                                <p class="text-[11px] text-cafien-muted">Optional PNG, JPG, or WEBP (max 2 MB).</p>
                                <p v-if="logoForm.errors.logo" class="mt-1 text-xs text-cafien-danger">{{ logoForm.errors.logo }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-3.5 py-2 text-xs font-semibold text-cafien-espresso transition hover:border-cafien-caramel hover:bg-cafien-cream">
                                <Upload class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>{{ logoForm.processing ? 'Uploading...' : 'Upload Logo' }}</span>
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="sr-only"
                                    :disabled="logoForm.processing"
                                    @change="onLogoFile"
                                />
                            </label>
                            <button
                                v-if="props.settings.shop_logo_url"
                                type="button"
                                class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-cafien-danger/30 bg-cafien-offwhite px-3 py-2 text-xs font-semibold text-cafien-danger hover:bg-cafien-danger-soft"
                                @click="removeLogo"
                            >
                                <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>Remove</span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="shop_name" class="block text-xs font-semibold text-cafien-ink">Shop Name *</label>
                            <input id="shop_name" v-model="settingsForm.shop_name" type="text" required class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm" />
                            <p v-if="settingsForm.errors.shop_name" class="mt-1 text-xs text-cafien-danger">{{ settingsForm.errors.shop_name }}</p>
                        </div>
                        <div>
                            <label for="shop_timezone" class="block text-xs font-semibold text-cafien-ink">Timezone *</label>
                            <select id="shop_timezone" v-model="settingsForm.shop_timezone" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm">
                                <option v-for="tz in props.timezones" :key="tz" :value="tz">{{ tz }}</option>
                            </select>
                            <p v-if="settingsForm.errors.shop_timezone" class="mt-1 text-xs text-cafien-danger">{{ settingsForm.errors.shop_timezone }}</p>
                        </div>
                    </div>

                    <div>
                        <label for="shop_tagline" class="block text-xs font-semibold text-cafien-ink">Hero Headline / Tagline</label>
                        <input id="shop_tagline" v-model="settingsForm.shop_tagline" type="text" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="shop_description" class="block text-xs font-semibold text-cafien-ink">Short Description</label>
                        <textarea id="shop_description" v-model="settingsForm.shop_description" rows="2" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm" />
                    </div>
                    <div>
                        <label for="shop_story" class="block text-xs font-semibold text-cafien-ink">About Story</label>
                        <textarea id="shop_story" v-model="settingsForm.shop_story" rows="3" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm" />
                    </div>
                </section>

                <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm space-y-4">
                    <h2 class="text-base font-bold text-cafien-espresso">Contact &amp; Location</h2>
                    <div>
                        <label for="shop_address" class="block text-xs font-semibold text-cafien-ink">Address</label>
                        <textarea id="shop_address" v-model="settingsForm.shop_address" rows="2" placeholder="Leave blank if not published yet" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm" />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="shop_phone" class="block text-xs font-semibold text-cafien-ink">Phone</label>
                            <input id="shop_phone" v-model="settingsForm.shop_phone" type="text" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm" />
                        </div>
                        <div>
                            <label for="shop_email" class="block text-xs font-semibold text-cafien-ink">Public Email</label>
                            <input id="shop_email" v-model="settingsForm.shop_email" type="email" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm" />
                            <p v-if="settingsForm.errors.shop_email" class="mt-1 text-xs text-cafien-danger">{{ settingsForm.errors.shop_email }}</p>
                        </div>
                        <div>
                            <label for="shop_instagram" class="block text-xs font-semibold text-cafien-ink">Instagram Handle</label>
                            <input id="shop_instagram" v-model="settingsForm.shop_instagram" type="text" placeholder="@cafien" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label for="shop_map_embed_url" class="block text-xs font-semibold text-cafien-ink">Google Maps Embed URL (HTTPS only)</label>
                        <input id="shop_map_embed_url" v-model="settingsForm.shop_map_embed_url" type="url" placeholder="https://www.google.com/maps/embed?..." class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm" />
                        <p v-if="settingsForm.errors.shop_map_embed_url" class="mt-1 text-xs text-cafien-danger">{{ settingsForm.errors.shop_map_embed_url }}</p>
                    </div>
                </section>

                <section class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm space-y-4">
                    <h2 class="text-base font-bold text-cafien-espresso">Occupancy &amp; Reservation Policy</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="crowd_quiet_max" class="block text-xs font-semibold text-cafien-ink">Quiet Max (%)</label>
                            <input id="crowd_quiet_max" v-model.number="settingsForm.crowd_quiet_max" type="number" min="5" max="90" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3 py-2 text-sm" />
                            <p v-if="settingsForm.errors.crowd_quiet_max" class="mt-1 text-xs text-cafien-danger">{{ settingsForm.errors.crowd_quiet_max }}</p>
                        </div>
                        <div>
                            <label for="crowd_normal_max" class="block text-xs font-semibold text-cafien-ink">Normal Max (%)</label>
                            <input id="crowd_normal_max" v-model.number="settingsForm.crowd_normal_max" type="number" min="10" max="99" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3 py-2 text-sm" />
                            <p v-if="settingsForm.errors.crowd_normal_max" class="mt-1 text-xs text-cafien-danger">{{ settingsForm.errors.crowd_normal_max }}</p>
                        </div>
                        <div>
                            <label for="res_pending" class="block text-xs font-semibold text-cafien-ink">Pending Hold (min)</label>
                            <input id="res_pending" v-model.number="settingsForm.reservation_pending_timeout_minutes" type="number" min="5" max="240" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label for="res_dur" class="block text-xs font-semibold text-cafien-ink">Default Duration (min)</label>
                            <input id="res_dur" v-model.number="settingsForm.reservation_default_duration_minutes" type="number" min="30" max="480" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div class="border-t border-cafien-cream-deep pt-4">
                        <label class="flex items-start gap-3 text-sm text-cafien-ink">
                            <input
                                v-model="settingsForm.public_live_video_enabled"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 rounded border-cafien-cream-deep text-cafien-espresso focus:ring-cafien-caramel"
                            />
                            <span>
                                <span class="block font-semibold text-cafien-espresso">Enable Public Real-Time Room Video (Privacy-Blurred)</span>
                                <span class="block text-xs text-cafien-muted">
                                    Allows visitors on the live floor map to view the anonymized live camera feed (faces blurred automatically by Python AI).
                                </span>
                            </span>
                        </label>
                    </div>
                </section>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="settingsForm.processing"
                        class="inline-flex items-center gap-2 rounded-xl bg-cafien-espresso px-6 py-3 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm hover:bg-cafien-roast disabled:opacity-55"
                    >
                        <Loader2 v-if="settingsForm.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                        <Save v-else class="h-4 w-4" aria-hidden="true" />
                        <span>{{ settingsForm.processing ? 'Saving...' : 'Save Settings' }}</span>
                    </button>
                </div>
            </form>

            <!-- Tab 2: Weekly Operating Hours -->
            <form
                v-if="activeTab === 'hours'"
                class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm space-y-5"
                @submit.prevent="saveHours"
            >
                <div>
                    <h2 class="text-base font-bold text-cafien-espresso">Weekly Operating Hours</h2>
                    <p class="mt-1 text-xs text-cafien-muted">
                        Used on the public website and to validate reservation time slots.
                    </p>
                </div>

                <div class="divide-y divide-cafien-cream-deep">
                    <div
                        v-for="(row, index) in hoursForm.hours"
                        :key="row.day_of_week"
                        class="flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex items-center justify-between sm:w-44">
                            <span class="text-sm font-semibold text-cafien-espresso">{{ row.day_name }}</span>
                            <label class="inline-flex items-center gap-2 text-xs text-cafien-muted sm:hidden">
                                <input v-model="row.is_closed" type="checkbox" class="rounded border-cafien-cream-deep text-cafien-espresso" />
                                Closed
                            </label>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <input
                                v-model="row.open_time"
                                type="time"
                                :disabled="row.is_closed"
                                class="rounded-xl border border-cafien-cream-deep px-3 py-1.5 text-sm disabled:bg-cafien-cream/70 disabled:text-cafien-muted"
                            />
                            <span class="text-xs text-cafien-muted">to</span>
                            <input
                                v-model="row.close_time"
                                type="time"
                                :disabled="row.is_closed"
                                class="rounded-xl border border-cafien-cream-deep px-3 py-1.5 text-sm disabled:bg-cafien-cream/70 disabled:text-cafien-muted"
                            />
                            <label class="hidden items-center gap-2 text-xs text-cafien-muted sm:inline-flex">
                                <input v-model="row.is_closed" type="checkbox" class="rounded border-cafien-cream-deep text-cafien-espresso" />
                                Closed
                            </label>
                        </div>

                        <p
                            v-if="(hoursForm.errors as Record<string, string>)[`hours.${index}.close_time`] || (hoursForm.errors as Record<string, string>)[`hours.${index}.open_time`]"
                            class="text-xs text-cafien-danger"
                        >
                            {{ (hoursForm.errors as Record<string, string>)[`hours.${index}.close_time`] || (hoursForm.errors as Record<string, string>)[`hours.${index}.open_time`] }}
                        </p>
                    </div>
                </div>

                <div class="flex justify-end border-t border-cafien-cream-deep pt-4">
                    <button
                        type="submit"
                        :disabled="hoursForm.processing"
                        class="inline-flex items-center gap-2 rounded-xl bg-cafien-espresso px-6 py-2.5 text-sm font-semibold text-cafien-offwhite hover:bg-cafien-roast disabled:opacity-55"
                    >
                        <Loader2 v-if="hoursForm.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                        <Save v-else class="h-4 w-4" aria-hidden="true" />
                        <span>Save Operating Hours</span>
                    </button>
                </div>
            </form>

            <!-- Tab 3: Gallery Management -->
            <div v-if="activeTab === 'gallery'" class="space-y-6">
                <form
                    class="rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-sm space-y-4"
                    @submit.prevent="uploadGallery"
                >
                    <h2 class="text-base font-bold text-cafien-espresso">Upload Gallery Photo</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="gal-title" class="block text-xs font-semibold text-cafien-ink">Title *</label>
                            <input id="gal-title" v-model="galleryForm.title" type="text" required class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm" />
                            <p v-if="galleryForm.errors.title" class="mt-1 text-xs text-cafien-danger">{{ galleryForm.errors.title }}</p>
                        </div>
                        <div>
                            <label for="gal-caption" class="block text-xs font-semibold text-cafien-ink">Caption</label>
                            <input id="gal-caption" v-model="galleryForm.caption" type="text" class="mt-1 w-full rounded-xl border border-cafien-cream-deep px-3.5 py-2.5 text-sm" />
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 rounded-xl border border-cafien-cream-deep bg-cafien-cream/40 p-4 sm:flex-row sm:items-center">
                        <div class="flex h-20 w-28 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-cafien-cream-deep bg-cafien-offwhite">
                            <img v-if="galleryPreview" :src="galleryPreview" alt="Preview" class="h-full w-full object-cover" />
                            <Upload v-else class="h-5 w-5 text-cafien-muted" aria-hidden="true" />
                        </div>
                        <div class="flex-1">
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                required
                                class="block w-full text-xs text-cafien-muted file:mr-3 file:rounded-lg file:border-0 file:bg-cafien-espresso file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-cafien-offwhite"
                                @change="onGalleryFile"
                            />
                            <p v-if="galleryForm.errors.image" class="mt-1.5 text-xs text-cafien-danger">{{ galleryForm.errors.image }}</p>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            :disabled="galleryForm.processing"
                            class="inline-flex items-center gap-2 rounded-xl bg-cafien-espresso px-5 py-2.5 text-sm font-semibold text-cafien-offwhite hover:bg-cafien-roast disabled:opacity-55"
                        >
                            <Loader2 v-if="galleryForm.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                            <span>Upload Photo</span>
                        </button>
                    </div>
                </form>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="item in props.galleries"
                        :key="item.id"
                        class="overflow-hidden rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite shadow-cafien-sm"
                    >
                        <img
                            v-if="item.image_url"
                            :src="item.image_url"
                            :alt="item.title"
                            class="aspect-[16/10] w-full object-cover"
                        />
                        <div class="p-4 space-y-3">
                            <div>
                                <p class="text-sm font-bold text-cafien-espresso">{{ item.title }}</p>
                                <p v-if="item.caption" class="mt-0.5 text-xs text-cafien-muted">{{ item.caption }}</p>
                            </div>
                            <div class="flex items-center justify-between border-t border-cafien-cream-deep pt-3">
                                <button
                                    type="button"
                                    class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                    :class="
                                        item.is_active
                                            ? 'bg-cafien-success-soft text-cafien-success'
                                            : 'bg-cafien-cream text-cafien-muted'
                                    "
                                    @click="toggleGalleryActive(item)"
                                >
                                    {{ item.is_active ? 'Visible' : 'Hidden' }}
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg p-1.5 text-cafien-danger hover:bg-cafien-danger-soft"
                                    @click="deletingGallery = item"
                                >
                                    <Trash2 class="h-4 w-4" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </div>

        <ConfirmModal
            :open="Boolean(deletingGallery)"
            title="Remove Gallery Photo"
            :message="`Remove '${deletingGallery?.title ?? ''}' from Cafien gallery?`"
            confirm-label="Remove"
            :processing="deletingBusy"
            @close="deletingGallery = null"
            @confirm="confirmDeleteGallery"
        />
    </AdminLayout>
</template>
