<script setup lang="ts">
import { computed } from 'vue';
import type { ReservationStatus } from '@/types';

const props = defineProps<{
    status: ReservationStatus | string;
}>();

const config = computed(() => {
    switch (props.status) {
        case 'confirmed':
            return { label: 'Confirmed', cls: 'bg-cafien-success-soft text-cafien-success border-cafien-success/25' };
        case 'pending':
            return { label: 'Pending', cls: 'bg-cafien-warning-soft text-cafien-warning border-cafien-warning/30' };
        case 'completed':
            return { label: 'Completed', cls: 'bg-cafien-espresso/10 text-cafien-espresso border-cafien-espresso/20' };
        case 'no_show':
            return { label: 'No-Show', cls: 'bg-cafien-danger-soft text-cafien-danger border-cafien-danger/25' };
        case 'cancelled':
        default:
            return { label: 'Cancelled', cls: 'bg-cafien-cream text-cafien-muted border-cafien-cream-deep' };
    }
});
</script>

<template>
    <span
        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
        :class="config.cls"
    >
        {{ config.label }}
    </span>
</template>
