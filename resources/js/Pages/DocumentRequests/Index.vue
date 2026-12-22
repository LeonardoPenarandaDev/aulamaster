<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    requests: Object,
    types: Object,
    statuses: Object,
    filters: Object,
});

const page = usePage();

const statusClasses = {
    solicitado: 'bg-amber-50 text-amber-700',
    validado: 'bg-emerald-50 text-emerald-700',
    rechazado: 'bg-rose-50 text-rose-700',
};

const reviewing = ref(null);
const mode = ref('approve');
const approveForm = useForm({ amount: '', payment_method: '', receipt_reference: '' });
const rejectForm = useForm({ notes: '' });

function filterBy(status) {
    router.get(route('document-requests.index'), { status }, { preserveState: true, replace: true });
}

function startReview(item, action) {
    reviewing.value = item.id;
    mode.value = action;
    approveForm.reset();
    approveForm.clearErrors();
    rejectForm.reset();
    rejectForm.clearErrors();
}

function approve(item) {
    approveForm.post(route('document-requests.approve', item.id), {
        preserveScroll: true,
        onSuccess: () => (reviewing.value = null),
    });
}

function reject(item) {
    rejectForm.post(route('document-requests.reject', item.id), {
        preserveScroll: true,
        onSuccess: () => (reviewing.value = null),
    });
}

function money(value) {
    return value === null || value === undefined ? '' : `$${Number(value).toLocaleString('es-CO')}`;
}
</script>

<template>
    <Head title="Constancias y certificados" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Constancias y certificados</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div v-if="page.props.flash?.success" class="rounded-xl border border-emerald-100 bg-emerald-50 p-4 text-sm text-emerald-700">
                    {{ page.props.flash.success }}
                </div>

                <p class="text-sm text-gray-500">
                    Los estudiantes solicitan su constancia de estudio o su certificado desde el portal. El documento se genera solo,
                    pero pueden descargarlo únicamente cuando se valida el pago aquí.
                </p>

                <nav class="flex flex-wrap gap-2">
                    <button
                        v-for="(label, key) in statuses"
                        :key="key"
                        type="button"
                        class="rounded-full border px-4 py-1.5 text-sm font-medium"
                        :class="filters.status === key ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-gray-700 hover:bg-slate-50'"
                        @click="filterBy(key)"
                    >
                        {{ key === 'solicitado' ? 'Pendientes' : key === 'validado' ? 'Validadas' : 'Rechazadas' }}
                    </button>
                </nav>

                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white">
                    <ul class="divide-y divide-slate-100">
                        <li v-for="item in requests.data" :key="item.id" class="space-y-3 p-5 text-sm">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-gray-900">{{ item.student.name }} <span class="font-normal text-gray-400">· {{ item.student.code }}</span></p>
                                    <p class="text-gray-600">{{ types[item.type] }}<template v-if="item.level"> · {{ item.level }}</template></p>
                                    <p v-if="item.addressed_to" class="text-xs text-gray-500">Dirigida a: {{ item.addressed_to }}</p>
                                    <p class="text-xs text-gray-500">
                                        Solicitada el {{ item.requested_at }}
                                        <template v-if="item.reviewed_at"> · Revisada el {{ item.reviewed_at }} por {{ item.reviewed_by }}</template>
                                        <template v-if="item.amount"> · Pago {{ money(item.amount) }}</template>
                                    </p>
                                    <p v-if="item.notes" class="mt-1 text-rose-700">Motivo: {{ item.notes }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="statusClasses[item.status]">{{ statuses[item.status] }}</span>
                                    <a v-if="item.has_receipt" :href="route('document-requests.receipt', item.id)" target="_blank" class="font-medium text-indigo-600 hover:text-indigo-800">Ver comprobante</a>
                                    <a v-if="item.status !== 'rechazado'" :href="route('document-requests.download', item.id)" class="font-medium text-indigo-600 hover:text-indigo-800">Vista previa PDF</a>
                                </div>
                            </div>

                            <div v-if="item.can_review && reviewing !== item.id" class="flex flex-wrap gap-2">
                                <PrimaryButton type="button" @click="startReview(item, 'approve')">Validar pago</PrimaryButton>
                                <SecondaryButton type="button" @click="startReview(item, 'reject')">Rechazar</SecondaryButton>
                            </div>

                            <form
                                v-if="reviewing === item.id && mode === 'approve'"
                                class="grid grid-cols-1 gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-3"
                                @submit.prevent="approve(item)"
                            >
                                <div>
                                    <InputLabel :for="`amount-${item.id}`" value="Valor pagado" />
                                    <TextInput :id="`amount-${item.id}`" v-model="approveForm.amount" type="number" min="0" step="1" class="mt-1 block w-full" required />
                                    <p class="mt-1 text-xs text-gray-500">0 si no tiene costo.</p>
                                    <InputError class="mt-1" :message="approveForm.errors.amount" />
                                </div>
                                <div>
                                    <InputLabel :for="`method-${item.id}`" value="Método de pago" />
                                    <TextInput :id="`method-${item.id}`" v-model="approveForm.payment_method" class="mt-1 block w-full" placeholder="Efectivo, transferencia…" />
                                </div>
                                <div>
                                    <InputLabel :for="`reference-${item.id}`" value="Referencia" />
                                    <TextInput :id="`reference-${item.id}`" v-model="approveForm.receipt_reference" class="mt-1 block w-full" />
                                </div>
                                <div class="flex gap-2 sm:col-span-3">
                                    <PrimaryButton :disabled="approveForm.processing">Confirmar pago</PrimaryButton>
                                    <SecondaryButton type="button" @click="reviewing = null">Cancelar</SecondaryButton>
                                </div>
                            </form>

                            <form v-if="reviewing === item.id && mode === 'reject'" class="space-y-3 rounded-xl bg-slate-50 p-4" @submit.prevent="reject(item)">
                                <div>
                                    <InputLabel :for="`notes-${item.id}`" value="Motivo (lo verá el estudiante)" />
                                    <TextInput :id="`notes-${item.id}`" v-model="rejectForm.notes" class="mt-1 block w-full" required />
                                    <InputError class="mt-1" :message="rejectForm.errors.notes" />
                                </div>
                                <div class="flex gap-2">
                                    <DangerButton :disabled="rejectForm.processing">Rechazar solicitud</DangerButton>
                                    <SecondaryButton type="button" @click="reviewing = null">Cancelar</SecondaryButton>
                                </div>
                            </form>
                        </li>
                        <li v-if="requests.data.length === 0" class="p-5 text-sm text-gray-500">No hay solicitudes en este estado.</li>
                    </ul>
                </div>

                <div v-if="requests.links.length > 3" class="flex flex-wrap gap-2">
                    <Link
                        v-for="link in requests.links"
                        :key="link.label"
                        :href="link.url ?? '#'"
                        v-html="link.label"
                        class="rounded-lg border px-3 py-1.5 text-sm"
                        :class="[
                            link.active ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50',
                            !link.url ? 'pointer-events-none opacity-50' : '',
                        ]"
                    />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
