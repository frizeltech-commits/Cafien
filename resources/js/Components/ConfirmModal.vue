<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue';
import { AlertTriangle, Loader2, X } from 'lucide-vue-next';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        message: string;
        confirmLabel?: string;
        processing?: boolean;
    }>(),
    {
        confirmLabel: 'Delete',
        processing: false,
    }
);

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'confirm'): void;
}>();

const onKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && props.open && !props.processing) {
        emit('close');
    }
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <div
        v-if="open"
        role="dialog"
        aria-modal="true"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
    >
        <div
            class="fixed inset-0 bg-cafien-espresso/60 backdrop-blur-[2px]"
            aria-hidden="true"
            @click="!processing && emit('close')"
        />

        <div
            class="relative z-10 w-full max-w-md rounded-2xl border border-cafien-cream-deep bg-cafien-offwhite p-6 shadow-cafien-lg"
        >
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-cafien-danger-soft text-cafien-danger">
                        <AlertTriangle class="h-5 w-5" aria-hidden="true" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-cafien-espresso">{{ title }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-cafien-muted">{{ message }}</p>
                    </div>
                </div>
                <button
                    type="button"
                    :disabled="processing"
                    aria-label="Close modal"
                    class="rounded-lg p-1 text-cafien-muted transition hover:bg-cafien-cream hover:text-cafien-espresso disabled:opacity-50"
                    @click="emit('close')"
                >
                    <X class="h-4 w-4" aria-hidden="true" />
                </button>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    :disabled="processing"
                    class="rounded-xl border border-cafien-cream-deep bg-cafien-offwhite px-4 py-2 text-sm font-semibold text-cafien-espresso transition hover:bg-cafien-cream disabled:opacity-50"
                    @click="emit('close')"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    :disabled="processing"
                    class="inline-flex items-center gap-2 rounded-xl bg-cafien-danger px-4 py-2 text-sm font-semibold text-white transition hover:bg-cafien-danger/90 disabled:opacity-55"
                    @click="emit('confirm')"
                >
                    <Loader2 v-if="processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                    <span>{{ processing ? 'Processing...' : confirmLabel }}</span>
                </button>
            </div>
        </div>
    </div>
</template>
