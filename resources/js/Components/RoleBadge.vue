<script setup lang="ts">
import { computed } from 'vue';
import type { UserRoleSlug } from '@/types';

const props = defineProps<{
    role: UserRoleSlug | null | undefined;
    label?: string;
}>();

const badgeClass = computed(() => {
    switch (props.role) {
        case 'owner':
            return 'border-brand-900 bg-brand-900 text-white';
        case 'admin':
            return 'border-brand-200 bg-brand-100 text-brand-900';
        case 'staff':
            return 'border-brand-200 bg-brand-50 text-brand-800';
        case 'customer':
            return 'border-slate-200 bg-slate-100 text-slate-700';
        default:
            return 'border-slate-200 bg-slate-50 text-slate-600';
    }
});

const displayLabel = computed(() => {
    if (props.label) return props.label;
    if (!props.role) return 'Guest';
    return props.role.charAt(0).toUpperCase() + props.role.slice(1);
});
</script>

<template>
    <span
        class="inline-flex items-center rounded-lg border px-2.5 py-0.5 text-xs font-semibold"
        :class="badgeClass"
    >
        {{ displayLabel }}
    </span>
</template>
