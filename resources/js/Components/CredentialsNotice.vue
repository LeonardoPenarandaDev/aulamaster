<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

/**
 * Datos de ingreso recién creados o restablecidos para un estudiante (parte
 * 15.3 del plan de mejoras): avisa si se enviaron por correo y deja listo el
 * mensaje para enviarlos por WhatsApp.
 */
const page = usePage();
const credentials = computed(() => page.props.flash?.credentials ?? null);
const dismissed = ref(false);
const copied = ref(false);

watch(credentials, () => {
    dismissed.value = false;
    copied.value = false;
});

/**
 * wa.me necesita el número con indicativo de país: a los celulares locales
 * de 10 dígitos se les antepone el 57 (Colombia).
 */
const whatsappUrl = computed(() => {
    if (!credentials.value) {
        return null;
    }

    let digits = (credentials.value.phone ?? '').replace(/\D/g, '');

    if (digits.length === 10) {
        digits = `57${digits}`;
    }

    const text = encodeURIComponent(credentials.value.message);

    return digits ? `https://wa.me/${digits}?text=${text}` : `https://wa.me/?text=${text}`;
});

async function copy() {
    try {
        await navigator.clipboard.writeText(credentials.value.message);
        copied.value = true;
    } catch {
        copied.value = false;
    }
}
</script>

<template>
    <div v-if="credentials && !dismissed" class="px-4 pt-6 sm:px-6 lg:px-8">
        <div class="rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1">
                    <p class="font-semibold">Datos de ingreso de {{ credentials.name }}</p>
                    <p>Usuario: <span class="font-mono">{{ credentials.email }}</span> · Contraseña: <span class="font-mono">{{ credentials.password }}</span></p>
                    <p class="text-indigo-700">
                        <template v-if="credentials.emailed">Se enviaron por correo a {{ credentials.email }}.</template>
                        <template v-else>No tiene correo registrado: envíalos por WhatsApp.</template>
                    </p>
                </div>
                <button type="button" class="text-indigo-500 hover:text-indigo-800" aria-label="Cerrar" @click="dismissed = true">✕</button>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                <a
                    :href="whatsappUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-lg bg-emerald-600 px-3 py-1.5 font-semibold text-white hover:bg-emerald-700"
                >
                    Enviar por WhatsApp
                </a>
                <button type="button" class="rounded-lg border border-indigo-200 bg-white px-3 py-1.5 font-medium hover:bg-indigo-100" @click="copy">
                    {{ copied ? 'Copiado' : 'Copiar mensaje' }}
                </button>
            </div>
            <p v-if="!credentials.phone" class="mt-2 text-xs text-indigo-700">No tiene celular registrado: elige el contacto en WhatsApp.</p>
        </div>
    </div>
</template>
