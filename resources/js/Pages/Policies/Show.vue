<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    title: String,
    paragraphs: Array,
    updatedAt: { type: String, default: null },
});
</script>

<template>
    <GuestLayout wide>
        <Head :title="title" />

        <h1 class="text-lg font-semibold text-gray-900">{{ title }}</h1>
        <p v-if="updatedAt" class="mt-1 text-xs text-gray-500">Vigente desde el {{ updatedAt }}</p>

        <div class="mt-6 space-y-4 text-sm leading-relaxed text-gray-700">
            <p v-for="(paragraph, index) in paragraphs" :key="index" class="whitespace-pre-line">{{ paragraph }}</p>
        </div>
    </GuestLayout>
</template>
