<script setup lang="ts">
import { computed, ref } from 'vue';
import { Eye, EyeOff } from 'lucide-vue-next';

const props = withDefaults(
    defineProps<{
        id: string;
        label: string;
        modelValue: string;
        placeholder?: string;
        autocomplete?: string;
        required?: boolean;
        disabled?: boolean;
        error?: string;
    }>(),
    {
        placeholder: 'Enter your password',
        autocomplete: 'current-password',
        required: false,
        disabled: false,
        error: '',
    }
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const visible = ref(false);

const describedBy = computed(() => (props.error ? `${props.id}-error` : undefined));
</script>

<template>
    <div class="space-y-1.5">
        <div class="flex items-center justify-between gap-2">
            <label :for="id" class="block text-sm font-medium text-cafien-ink">
                {{ label }}
                <span v-if="required" class="text-cafien-caramel" aria-hidden="true">*</span>
            </label>
            <slot name="label-right" />
        </div>

        <div class="relative">
            <input
                :id="id"
                :type="visible ? 'text' : 'password'"
                :value="modelValue"
                :placeholder="placeholder"
                :autocomplete="autocomplete"
                :required="required"
                :disabled="disabled"
                :aria-invalid="Boolean(error)"
                :aria-describedby="describedBy"
                class="block w-full rounded-xl border py-3 pl-4 pr-11 text-sm text-cafien-ink placeholder:text-cafien-muted/70 transition focus:outline-none focus:ring-2 focus:ring-offset-0 disabled:cursor-not-allowed disabled:bg-cafien-cream/70 disabled:text-cafien-muted"
                :class="
                    error
                        ? 'border-cafien-danger bg-cafien-danger-soft/40 focus:border-cafien-danger focus:ring-cafien-danger/25'
                        : 'border-cafien-cream-deep bg-cafien-offwhite hover:border-cafien-caramel/60 focus:border-cafien-caramel focus:ring-cafien-caramel/25'
                "
                @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
            />

            <button
                type="button"
                :disabled="disabled"
                :aria-label="visible ? 'Hide password' : 'Show password'"
                :aria-pressed="visible"
                class="absolute inset-y-0 right-0 flex items-center justify-center px-3.5 text-cafien-muted transition hover:text-cafien-espresso focus:outline-none focus-visible:text-cafien-espresso focus-visible:ring-2 focus-visible:ring-cafien-caramel rounded-r-xl disabled:opacity-50"
                @click="visible = !visible"
            >
                <EyeOff v-if="visible" class="h-4 w-4" aria-hidden="true" />
                <Eye v-else class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>

        <p v-if="error" :id="`${id}-error`" role="alert" class="text-xs font-medium text-cafien-danger">
            {{ error }}
        </p>
    </div>
</template>
