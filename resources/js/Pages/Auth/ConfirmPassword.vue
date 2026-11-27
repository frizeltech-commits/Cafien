<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import PasswordInput from '@/Components/PasswordInput.vue';

const form = useForm({
    password: '',
});

const submit = () => {
    if (form.processing) return;

    form.post(route('password.confirm'), {
        onFinish: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <AuthLayout>
        <Head title="Confirm password" />

        <div class="space-y-6">
            <div class="space-y-2">
                <h2 class="text-2xl font-bold tracking-tight text-cafien-espresso">
                    Confirm your password
                </h2>
                <p class="text-sm text-cafien-muted">
                    This is a secure area of Cafien. Please confirm your password before continuing.
                </p>
            </div>

            <form class="space-y-5" novalidate @submit.prevent="submit">
                <PasswordInput
                    id="password"
                    v-model="form.password"
                    label="Password"
                    placeholder="Enter your current password"
                    autocomplete="current-password"
                    required
                    :disabled="form.processing"
                    :error="form.errors.password"
                />

                <button
                    type="submit"
                    :disabled="form.processing"
                    :aria-busy="form.processing"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-cafien-espresso px-5 py-3.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-cafien-espresso/55"
                >
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                    <span>{{ form.processing ? 'Confirming...' : 'Confirm password' }}</span>
                </button>
            </form>
        </div>
    </AuthLayout>
</template>
