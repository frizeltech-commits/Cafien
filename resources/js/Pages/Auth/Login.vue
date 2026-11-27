<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import FormInput from '@/Components/FormInput.vue';
import PasswordInput from '@/Components/PasswordInput.vue';

const props = withDefaults(
    defineProps<{
        canResetPassword?: boolean;
        canRegister?: boolean;
        status?: string;
    }>(),
    {
        canResetPassword: false,
        canRegister: false,
        status: '',
    }
);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    if (form.processing) return;

    form.post(route('login'), {
        onFinish: () => {
            form.reset('password');
        },
    });
};
</script>

<template>
    <AuthLayout>
        <Head title="Sign in" />

        <div class="space-y-7">
            <div class="space-y-2">
                <h2 class="text-2xl font-bold tracking-tight text-cafien-espresso sm:text-3xl">
                    Welcome back
                </h2>
                <p class="text-sm text-cafien-muted">
                    Sign in to continue to Cafien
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

                <PasswordInput
                    id="password"
                    v-model="form.password"
                    label="Password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                    :disabled="form.processing"
                    :error="form.errors.password"
                >
                    <template v-if="props.canResetPassword" #label-right>
                        <Link
                            :href="route('password.request')"
                            class="text-xs font-semibold text-cafien-caramel-dark transition hover:text-cafien-espresso hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel rounded"
                        >
                            Forgot password?
                        </Link>
                    </template>
                </PasswordInput>

                <div class="flex items-center justify-between">
                    <label for="remember" class="inline-flex cursor-pointer items-center gap-2.5 select-none">
                        <input
                            id="remember"
                            v-model="form.remember"
                            type="checkbox"
                            name="remember"
                            :disabled="form.processing"
                            class="h-4 w-4 rounded border-cafien-cream-deep text-cafien-espresso focus:ring-2 focus:ring-cafien-caramel/40 focus:ring-offset-0 disabled:opacity-50"
                        />
                        <span class="text-sm text-cafien-ink">Remember me</span>
                    </label>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    :aria-busy="form.processing"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-cafien-espresso px-5 py-3.5 text-sm font-semibold text-cafien-offwhite shadow-cafien-sm transition hover:bg-cafien-roast active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel focus-visible:ring-offset-2 focus-visible:ring-offset-cafien-offwhite disabled:cursor-not-allowed disabled:bg-cafien-espresso/55 disabled:active:scale-100"
                >
                    <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                    <span>{{ form.processing ? 'Signing in...' : 'Sign in' }}</span>
                </button>
            </form>

            <div
                v-if="props.canRegister"
                class="border-t border-cafien-cream-deep pt-6 text-center text-sm text-cafien-muted"
            >
                New to Cafien?
                <Link
                    :href="route('register')"
                    class="ml-1 font-semibold text-cafien-espresso transition hover:text-cafien-caramel-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-cafien-caramel rounded"
                >
                    Create an account
                </Link>
            </div>
        </div>
    </AuthLayout>
</template>
