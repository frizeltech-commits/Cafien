<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import FormInput from '@/Components/FormInput.vue';
import PasswordInput from '@/Components/PasswordInput.vue';

const props = defineProps<{
    email: string;
    token: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    if (form.processing) return;

    form.post(route('password.store'), {
        onFinish: () => {
            form.reset('password', 'password_confirmation');
        },
    });
};
</script>

<template>
    <AuthLayout>
        <Head title="Reset password" />

        <div class="space-y-6">
            <div class="space-y-2">
                <h2 class="text-2xl font-bold tracking-tight text-cafien-espresso sm:text-3xl">
                    Choose a new password
                </h2>
                <p class="text-sm text-cafien-muted">
                    Update your Cafien account credentials below.
                </p>
            </div>

            <form class="space-y-4" novalidate @submit.prevent="submit">
                <FormInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    label="Email address"
                    autocomplete="username"
                    required
                    autofocus
                    :disabled="form.processing"
                    :error="form.errors.email"
                />

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    label="New password"
                    placeholder="Create a new password"
                    autocomplete="new-password"
                    required
                    :disabled="form.processing"
                    :error="form.errors.password"
                />

                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    label="Confirm new password"
                    placeholder="Repeat your new password"
                    autocomplete="new-password"
                    required
                    :disabled="form.processing"
                    :error="form.errors.password_confirmation"
                />

                <button
                    type="submit"
                    :disabled="form.processing"
                    :aria-busy="form.processing"
                    class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-cafien-espresso px-5 py-3.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-cafien-espresso/55"
                >
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                    <span>{{ form.processing ? 'Updating password...' : 'Reset password' }}</span>
                </button>
            </form>
        </div>
    </AuthLayout>
</template>
