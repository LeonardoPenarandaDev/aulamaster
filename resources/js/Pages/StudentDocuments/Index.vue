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
    addressed_to: '',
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
        onSuccess: () => form.reset('receipt', 'addressed_to'),
    });
}
</script>

<template>
    <Head :title="$t('Mis documentos')" />

    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $t('Mis documentos') }}</h2>
        </template>

        <div class="space-y-4">
            <div v-if="page.props.flash?.success" class="rounded-2xl bg-green-50 p-4 text-sm text-green-700">{{ page.props.flash.success }}</div>

            <PortalCard :title="$t('Manual y contratos')">
                <div class="flex flex-wrap gap-2">
                    <PortalButton v-if="hasManual" :href="route('student-manual.show')" external variant="secondary" size="sm">{{ $t('Manual del estudiante') }}</PortalButton>
                    <PortalButton :href="route('student-contracts.index')" variant="secondary" size="sm">{{ $t('Mis contratos') }}</PortalButton>
                </div>
            </PortalCard>

            <PortalCard :title="$t('Solicitar constancia o certificado')" :subtitle="$t('Cuando validemos el pago, el documento queda listo para descargar aquí.')">
                <p v-if="enrollments.length === 0" class="text-sm text-gray-500">{{ $t('Todavía no tienes matrículas para solicitar documentos.') }}</p>

                <form v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2" @submit.prevent="submit">
                    <div>
                        <label for="type" class="text-sm font-medium text-gray-700">{{ $t('Documento') }}</label>
                        <select id="type" v-model="form.type" :class="selectClasses">
                            <option v-for="(label, key) in types" :key="key" :value="key">{{ $t(label) }}</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.type" />
                    </div>
                    <div>
                        <label for="enrollment_id" class="text-sm font-medium text-gray-700">{{ $t('Nivel') }}</label>
                        <select id="enrollment_id" v-model="form.enrollment_id" :class="selectClasses" :disabled="availableEnrollments.length === 0">
                            <option v-for="enrollment in availableEnrollments" :key="enrollment.id" :value="enrollment.id">{{ enrollment.label }}</option>
                        </select>
                        <p v-if="availableEnrollments.length === 0" class="mt-1 text-xs text-gray-500">{{ $t('El certificado se puede pedir cuando apruebes un nivel.') }}</p>
                        <InputError class="mt-1" :message="form.errors.enrollment_id" />
                    </div>
                    <div v-if="form.type === 'constancia'" class="sm:col-span-2">
                        <label for="addressed_to" class="text-sm font-medium text-gray-700">{{ $t('Dirigida a (opcional)') }}</label>
                        <input id="addressed_to" v-model="form.addressed_to" type="text" maxlength="255" :class="selectClasses" :placeholder="$t('Ej: A quien corresponda, Banco, Embajada…')" />
                        <InputError class="mt-1" :message="form.errors.addressed_to" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="receipt" class="text-sm font-medium text-gray-700">{{ $t('Comprobante de pago (opcional)') }}</label>
                        <input
                            id="receipt"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,application/pdf"
                            class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium"
                            @input="form.receipt = $event.target.files[0] ?? null"
                        />
                        <p class="mt-1 text-xs text-gray-500">{{ $t('Si ya pagaste por transferencia, súbelo (foto o PDF, máximo 5 MB). Si pagas en la oficina, no hace falta.') }}</p>
                        <InputError class="mt-1" :message="form.errors.receipt" />
                    </div>
                    <div class="sm:col-span-2">
                        <PortalButton type="submit" :disabled="form.processing || !form.enrollment_id">{{ $t('Solicitar') }}</PortalButton>
                    </div>
                </form>
            </PortalCard>

            <PortalCard :title="$t('Mis solicitudes')">
                <ul v-if="requests.length" class="divide-y divide-gray-100">
                    <li v-for="item in requests" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                        <div>
                            <p class="font-medium text-gray-900">{{ $t(types[item.type]) }}<template v-if="item.level"> · {{ item.level }}</template></p>
                            <p class="text-gray-500">{{ $t('Solicitada el :date', { date: item.requested_at }) }}</p>
                            <p v-if="item.status === 'rechazado' && item.notes" class="mt-1 text-rose-700">{{ $t('Motivo: :reason', { reason: item.notes }) }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="statusClasses[item.status]">{{ $t(statuses[item.status]) }}</span>
                            <a
                                v-if="item.status === 'validado'"
                                :href="route('document-requests.download', item.id)"
                                class="font-semibold text-indigo-600 hover:text-indigo-800"
                            >
                                {{ $t('Descargar PDF') }}
                            </a>
                        </div>
                    </li>
                </ul>
                <p v-else class="text-sm text-gray-500">{{ $t('Todavía no has solicitado documentos.') }}</p>
            </PortalCard>
        </div>
    </AppLayout>
</template>
