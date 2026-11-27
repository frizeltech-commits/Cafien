<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import TableFloorSketch from '@/Components/TableFloorSketch.vue';
import type { PublicOccupancyPayload } from '@/types';

const props = defineProps<{
    initialOccupancy: PublicOccupancyPayload;
}>();
</script>

<template>
    <Head title="Live Denah Meja" />

    <PublicLayout>
        <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
            <TableFloorSketch :initial-occupancy="props.initialOccupancy" />
        </section>
    </PublicLayout>
</template>
