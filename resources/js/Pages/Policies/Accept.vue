<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    paragraphs: Array,
    updatedAt: { type: String, default: null },
    isUpdate: { type: Boolean, default: false },
});

const form = useForm({ accepted: false });

function submit() {
    form.post(route('privacy-consent.store'));
}
</script>

<template>
    <GuestLayout wide>
        <Head title="Tratamiento de datos personales" />

        <h1 class="text-lg font-semibold text-gray-900">Política de tratamiento de datos personales</h1>
        <p class="mt-1 text-sm text-gray-500">
            <template v-if="isUpdate">La política se actualizó<template v-if="updatedAt"> el {{ updatedAt }}</template>. Léela y acéptala para continuar.</template>
            <template v-else>Antes de continuar, lee y acepta cómo tratamos tus datos personales (Ley 1581 de 2012).</template>
        </p>

        <div class="mt-5 max-h-96 space-y-4 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm leading-relaxed text-gray-700">
            <p v-for="(paragraph, index) in paragraphs" :key="index" class="whitespace-pre-line">{{ paragraph }}</p>
        </div>

        <form class="mt-5 space-y-4" @submit.prevent="submit">
            <label class="flex items-start gap-3 text-sm text-gray-800">
                <input v-model="form.accepted" type="checkbox" class="mt-0.5 h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                <span>He leído y acepto la política de tratamiento de datos personales y autorizo a la institución a tratar mis datos según lo descrito.</span>
            </label>
            <InputError :message="form.errors.accepted" />

            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link :href="route('logout')" method="post" as="button" class="text-sm text-gray-500 underline hover:text-gray-800">Cerrar sesión</Link>
                <PrimaryButton :disabled="form.processing || !form.accepted">Aceptar y continuar</PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
