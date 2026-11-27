<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const props = withDefaults(
    defineProps<{
        status?: string;
    }>(),
    {
        status: '',
    }
);

const form = useForm({});

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');

const submit = () => {
    if (form.processing) return;
    form.post(route('verification.send'));
};
</script>

<template>
    <AuthLayout>
        <Head title="Verify email" />

        <div class="space-y-6">
            <div class="space-y-2">
                <h2 class="text-2xl font-bold tracking-tight text-cafien-espresso">
                    Verify your email
                </h2>
                <p class="text-sm leading-relaxed text-cafien-muted">
                    Before getting started, please verify your email address by clicking the link we sent to your inbox.
                </p>
            </div>

            <div
                v-if="verificationLinkSent"
                role="status"
                class="rounded-xl border border-cafien-success/25 bg-cafien-success-soft px-4 py-3 text-sm font-medium text-cafien-success"
            >
                A new verification link has been sent to the email address you registered with.
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-cafien-espresso px-5 py-3.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel disabled:opacity-55"
                >
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                    <span>{{ form.processing ? 'Sending...' : 'Resend verification email' }}</span>
                </button>

                <div class="text-center">
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="text-sm font-medium text-cafien-muted underline hover:text-cafien-espresso"
                    >
                        Sign out
                    </Link>
                </div>
            </form>
        </div>
    </AuthLayout>
</template>
