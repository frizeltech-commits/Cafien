<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { AlertCircle, CheckCircle2, X } from 'lucide-vue-next';

const props = withDefaults(
    defineProps<{
        message: string | null | undefined;
        variant?: 'success' | 'error';
        durationMs?: number;
    }>(),
    {
        variant: 'success',
        durationMs: 4500,
    }
);

const visible = ref(false);
const paused = ref(false);
let timer: number | null = null;

const clearTimer = () => {
    if (timer !== null) {
        window.clearTimeout(timer);
        timer = null;
    }
};

const startTimer = () => {
    clearTimer();
    if (!props.message || props.durationMs <= 0) return;
    timer = window.setTimeout(() => {
        if (!paused.value) {
            visible.value = false;
        }
    }, props.durationMs);
};

const dismiss = () => {
    clearTimer();
    visible.value = false;
};

const onKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && visible.value) {
        dismiss();
    }
};

watch(
    () => props.message,
    (msg) => {
        if (msg) {
            visible.value = true;
            startTimer();
        } else {
            visible.value = false;
            clearTimer();
        }
    },
    { immediate: true }
);

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    clearTimer();
});
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="translate-y-0 opacity-100"
        leave-to-class="translate-y-2 opacity-0"
    >
        <div
            v-if="visible && message"
            :role="variant === 'error' ? 'alert' : 'status'"
            aria-live="polite"
            class="fixed bottom-5 right-5 z-50 flex max-w-sm items-center gap-3 rounded-2xl border bg-white px-4 py-3 text-sm shadow-lifted"
            :class="
                variant === 'error'
                    ? 'border-red-200 text-red-900'
                    : 'border-brand-200 text-slate-900'
            "
            @mouseenter="paused = true"
            @mouseleave="paused = false; startTimer()"
            @focusin="paused = true"
            @focusout="paused = false; startTimer()"
        >
            <AlertCircle
                v-if="variant === 'error'"
                class="h-5 w-5 shrink-0 text-cafien-danger"
                aria-hidden="true"
            />
            <CheckCircle2
                v-else
                class="h-5 w-5 shrink-0 text-brand-700"
                aria-hidden="true"
            />
            <p class="flex-1 font-medium leading-snug">{{ message }}</p>
            <button
                type="button"
                aria-label="Tutup notifikasi"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
                @click="dismiss"
            >
                <X class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>
    </Transition>
</template>
