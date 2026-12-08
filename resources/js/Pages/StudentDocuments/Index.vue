<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import PortalButton from '@/Components/Portal/PortalButton.vue';
import PortalCard from '@/Components/Portal/PortalCard.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

const props = defineProps({
    hasManual: Boolean,
    types: Object,
    statuses: Object,
    enrollments: Array,
    requests: Array,
});

const page = usePage();

const form = useForm({
    type: 'constancia',
    enrollment_id: props.enrollments[0]?.id ?? '',
    receipt: null,
});

// El certificado solo se pide para niveles aprobados.
const availableEnrollments = computed(() => (form.type === 'certificado'
    ? props.enrollments.filter((enrollment) => enrollment.approved)
    : props.enrollments));

watch(() => form.type, () => {
    if (!availableEnrollments.value.some((enrollment) => enrollment.id === form.enrollment_id)) {
        form.enrollment_id = availableEnrollments.value[0]?.id ?? '';
    }
});

const statusClasses = {
    solicitado: 'bg-amber-50 text-amber-700',
    validado: 'bg-emerald-50 text-emerald-700',
    rechazado: 'bg-rose-50 text-rose-700',
};

const selectClasses = 'mt-1 block w-full rounded-xl border-gray-200 text-sm focus:border-indigo-500 focus:ring-indigo-500';

function submit() {
    form.post(route('student-documents.store'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => form.reset('receipt'),
    });
}
</script>

<template>
    <Head title="Mis documentos" />

    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Mis documentos</h2>
        </template>

        <div class="space-y-4">
            <div v-if="page.props.flash?.success" class="rounded-2xl bg-green-50 p-4 text-sm text-green-700">{{ page.props.flash.success }}</div>

            <PortalCard title="Manual y contratos">
                <div class="flex flex-wrap gap-2">
                    <PortalButton v-if="hasManual" :href="route('student-manual.show')" external variant="secondary" size="sm">Manual del estudiante</PortalButton>
                    <PortalButton :href="route('student-contracts.index')" variant="secondary" size="sm">Mis contratos</PortalButton>
                </div>
            </PortalCard>

            <PortalCard title="Solicitar constancia o certificado" subtitle="Cuando validemos el pago, el documento queda listo para descargar aquí.">
                <p v-if="enrollments.length === 0" class="text-sm text-gray-500">Todavía no tienes matrículas para solicitar documentos.</p>

                <form v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2" @submit.prevent="submit">
                    <div>
                        <label for="type" class="text-sm font-medium text-gray-700">Documento</label>
                        <select id="type" v-model="form.type" :class="selectClasses">
                            <option v-for="(label, key) in types" :key="key" :value="key">{{ label }}</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.type" />
                    </div>
                    <div>
                        <label for="enrollment_id" class="text-sm font-medium text-gray-700">Nivel</label>
                        <select id="enrollment_id" v-model="form.enrollment_id" :class="selectClasses" :disabled="availableEnrollments.length === 0">
                            <option v-for="enrollment in availableEnrollments" :key="enrollment.id" :value="enrollment.id">{{ enrollment.label }}</option>
                        </select>
                        <p v-if="availableEnrollments.length === 0" class="mt-1 text-xs text-gray-500">El certificado se puede pedir cuando apruebes un nivel.</p>
                        <InputError class="mt-1" :message="form.errors.enrollment_id" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="receipt" class="text-sm font-medium text-gray-700">Comprobante de pago (opcional)</label>
                        <input
                            id="receipt"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,application/pdf"
                            class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium"
                            @input="form.receipt = $event.target.files[0] ?? null"
                        />
                        <p class="mt-1 text-xs text-gray-500">Si ya pagaste por transferencia, súbelo (foto o PDF, máximo 5 MB). Si pagas en la oficina, no hace falta.</p>
                        <InputError class="mt-1" :message="form.errors.receipt" />
                    </div>
                    <div class="sm:col-span-2">
                        <PortalButton type="submit" :disabled="form.processing || !form.enrollment_id">Solicitar</PortalButton>
                    </div>
                </form>
            </PortalCard>

            <PortalCard title="Mis solicitudes">
                <ul v-if="requests.length" class="divide-y divide-gray-100">
                    <li v-for="item in requests" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                        <div>
                            <p class="font-medium text-gray-900">{{ types[item.type] }}<template v-if="item.level"> · {{ item.level }}</template></p>
                            <p class="text-gray-500">Solicitada el {{ item.requested_at }}</p>
                            <p v-if="item.status === 'rechazado' && item.notes" class="mt-1 text-rose-700">Motivo: {{ item.notes }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="statusClasses[item.status]">{{ statuses[item.status] }}</span>
                            <a
                                v-if="item.status === 'validado'"
                                :href="route('document-requests.download', item.id)"
                                class="font-semibold text-indigo-600 hover:text-indigo-800"
                            >
                                Descargar PDF
                            </a>
                        </div>
                    </li>
                </ul>
                <p v-else class="text-sm text-gray-500">Todavía no has solicitado documentos.</p>
            </PortalCard>
        </div>
    </AppLayout>
</template>
