<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import FormInput from '@/Components/FormInput.vue';
import PasswordInput from '@/Components/PasswordInput.vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    if (form.processing) return;

    form.post(route('register'), {
        onFinish: () => {
            form.reset('password', 'password_confirmation');
        },
    });
};
</script>

<template>
    <AuthLayout
        headline="Your favorite table awaits at Cafien."
        description="Create a guest account to stay connected with our specialty coffee house and manage your visits as upcoming reservation features launch."
    >
        <Head title="Create account" />

        <div class="space-y-7">
            <div class="space-y-2">
                <h2 class="text-2xl font-bold tracking-tight text-cafien-espresso sm:text-3xl">
                    Create your account
                </h2>
                <p class="text-sm text-cafien-muted">
                    Join Cafien as a registered guest.
                </p>
            </div>

            <form class="space-y-4" novalidate @submit.prevent="submit">
                <FormInput
                    id="name"
                    v-model="form.name"
                    type="text"
                    label="Full name"
                    placeholder="Enter your full name"
                    autocomplete="name"
                    required
                    autofocus
                    :disabled="form.processing"
                    :error="form.errors.name"
                />

                <FormInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    label="Email address"
                    placeholder="name@example.com"
                    autocomplete="username"
                    required
                    :disabled="form.processing"
                    :error="form.errors.email"
                />

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    label="Password"
                    placeholder="Create a strong password"
                    autocomplete="new-password"
                    required
                    :disabled="form.processing"
                    :error="form.errors.password"
                />

                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    label="Confirm password"
                    placeholder="Repeat your password"
                    autocomplete="new-password"
                    required
                    :disabled="form.processing"
                    :error="form.errors.password_confirmation"
                />

                <button
                    type="submit"
                    :disabled="form.processing"
                    :aria-busy="form.processing"
                    class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-cafien-espresso px-5 py-3.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel focus-visible:ring-offset-2 focus-visible:ring-offset-cafien-offwhite disabled:cursor-not-allowed disabled:bg-cafien-espresso/55 disabled:active:scale-100"
                >
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                    <span>{{ form.processing ? 'Creating account...' : 'Create account' }}</span>
                </button>
            </form>

            <div class="border-t border-cafien-cream-deep pt-6 text-center text-sm text-cafien-muted">
                Already have an account?
                <Link
                    :href="route('login')"
                    class="ml-1 font-semibold text-cafien-espresso transition hover:text-cafien-caramel-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel rounded"
                >
                    Sign in
                </Link>
            </div>
        </div>
    </AuthLayout>
</template>
