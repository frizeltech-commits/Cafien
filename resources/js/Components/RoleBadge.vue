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
            return 'bg-cafien-espresso text-cafien-offwhite border-cafien-espresso';
        case 'admin':
            return 'bg-cafien-roast/15 text-cafien-roast border-cafien-roast/25';
        case 'staff':
            return 'bg-cafien-caramel/15 text-cafien-caramel-dark border-cafien-caramel/30';
        case 'customer':
            return 'bg-cafien-cream-deep text-cafien-ink border-cafien-cream-deep';
        default:
            return 'bg-cafien-cream text-cafien-muted border-cafien-cream-deep';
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
        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold tracking-wide"
        :class="badgeClass"
    >
        {{ displayLabel }}
    </span>
</template>
