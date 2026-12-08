<script setup>
import { Link } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

/**
 * Aviso de cookies (parte 15.1 del plan de mejoras). La plataforma solo usa
 * cookies necesarias (sesión y seguridad), así que basta con informar; el
 * aviso se oculta en este navegador al pulsar "Entendido".
 */
const STORAGE_KEY = 'cookie-notice-accepted';

const visible = ref(false);

onMounted(() => {
    try {
        visible.value = window.localStorage.getItem(STORAGE_KEY) !== '1';
    } catch {
        visible.value = true;
    }
});

function accept() {
    try {
        window.localStorage.setItem(STORAGE_KEY, '1');
    } catch {
        // Sin almacenamiento local, el aviso solo se oculta en esta página.
    }

    visible.value = false;
}
</script>

<template>
    <div
        v-if="visible"
        role="region"
        aria-label="Aviso de cookies"
        class="fixed inset-x-3 bottom-3 z-50 mx-auto flex max-w-2xl flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-sm text-gray-700 shadow-lg sm:flex-row sm:items-center"
    >
        <p class="flex-1">
            Usamos solo las cookies necesarias para que inicies sesión y para proteger tu cuenta. No usamos cookies de publicidad.
            <Link v-if="$page.props.institution?.policies?.cookies" :href="route('policies.show', 'cookies')" class="font-medium text-indigo-600 hover:text-indigo-800">
                Más información
            </Link>
        </p>
        <button type="button" class="shrink-0 rounded-xl bg-indigo-600 px-4 py-2 font-semibold text-white hover:bg-indigo-700" @click="accept">
            Entendido
        </button>
    </div>
</template>
