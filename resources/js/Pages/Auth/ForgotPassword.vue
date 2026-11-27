<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import FormInput from '@/Components/FormInput.vue';

const props = withDefaults(
    defineProps<{
        status?: string;
    }>(),
    {
        status: '',
    }
);

const form = useForm({
    email: '',
});

const submit = () => {
    if (form.processing) return;
    form.post(route('password.email'));
};
</script>

<template>
    <AuthLayout>
        <Head title="Forgot password" />

        <div class="space-y-6">
            <div class="space-y-2">
                <h2 class="text-2xl font-bold tracking-tight text-cafien-espresso sm:text-3xl">
                    Reset your password
                </h2>
                <p class="text-sm leading-relaxed text-cafien-muted">
                    Enter the email address associated with your Cafien account and we will send a password reset link.
                </p>
            </div>

            <div
                v-if="props.status"
                role="status"
                class="rounded-xl border border-cafien-success/25 bg-cafien-success-soft px-4 py-3 text-sm font-medium text-cafien-success"
            >
                {{ props.status }}
            </div>

            <form class="space-y-5" novalidate @submit.prevent="submit">
                <FormInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    label="Email address"
                    placeholder="name@example.com"
                    autocomplete="username"
                    required
                    autofocus
                    :disabled="form.processing"
                    :error="form.errors.email"
                />

                <button
                    type="submit"
                    :disabled="form.processing"
                    :aria-busy="form.processing"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-cafien-espresso px-5 py-3.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-cafien-espresso/55"
                >
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                    <span>{{ form.processing ? 'Sending reset link...' : 'Send password reset link' }}</span>
                </button>
            </form>

            <div class="border-t border-cafien-cream-deep pt-5 text-center text-sm text-cafien-muted">
                Remembered your password?
                <Link
                    :href="route('login')"
                    class="ml-1 font-semibold text-cafien-espresso transition hover:text-cafien-caramel-dark hover:underline"
                >
                    Back to sign in
                </Link>
            </div>
        </div>
    </AuthLayout>
</template>
