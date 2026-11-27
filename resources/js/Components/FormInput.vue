<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        id: string;
        label: string;
        modelValue: string;
        type?: string;
        placeholder?: string;
        autocomplete?: string;
        required?: boolean;
        disabled?: boolean;
        autofocus?: boolean;
        error?: string;
        hint?: string;
    }>(),
    {
        type: 'text',
        placeholder: '',
        autocomplete: undefined,
        required: false,
        disabled: false,
        autofocus: false,
        error: '',
        hint: '',
    }
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const describedBy = computed(() => {
    if (props.error) return `${props.id}-error`;
    if (props.hint) return `${props.id}-hint`;
    return undefined;
});
</script>

<template>
    <div class="space-y-1.5">
        <label :for="id" class="block text-sm font-medium text-cafien-ink">
            {{ label }}
            <span v-if="required" class="text-cafien-caramel" aria-hidden="true">*</span>
        </label>

        <input
            :id="id"
            :type="type"
            :value="modelValue"
            :placeholder="placeholder"
            :autocomplete="autocomplete"
            :required="required"
            :disabled="disabled"
            :autofocus="autofocus"
            :aria-invalid="Boolean(error)"
            :aria-describedby="describedBy"
            class="block w-full rounded-xl border px-4 py-3 text-sm text-cafien-ink placeholder:text-cafien-muted/70 transition focus:outline-none focus:ring-2 focus:ring-offset-0 disabled:cursor-not-allowed disabled:bg-cafien-cream/70 disabled:text-cafien-muted"
            :class="
                error
                    ? 'border-cafien-danger bg-cafien-danger-soft/40 focus:border-cafien-danger focus:ring-cafien-danger/25'
                    : 'border-cafien-cream-deep bg-cafien-offwhite hover:border-cafien-caramel/60 focus:border-cafien-caramel focus:ring-cafien-caramel/25'
            "
            @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
        />

        <p v-if="error" :id="`${id}-error`" role="alert" class="text-xs font-medium text-cafien-danger">
            {{ error }}
        </p>
        <p v-else-if="hint" :id="`${id}-hint`" class="text-xs text-cafien-muted">
            {{ hint }}
        </p>
    </div>
</template>
