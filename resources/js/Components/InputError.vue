<script setup>
defineProps(['message']);
</script>

<template>
    <div v-show="message" role="alert">
        <p class="text-xs font-medium text-cafien-danger">
            {{ message }}
        </p>
    </div>
</template>
