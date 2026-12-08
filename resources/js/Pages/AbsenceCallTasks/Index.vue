<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    tasks: Object,
    outcomes: Object,
    filters: Object,
});

const page = usePage();

const completing = ref(null);
const form = useForm({ outcome: 'contactado', notes: '' });

function filterBy(status) {
    router.get(route('absence-call-tasks.index'), { status }, { preserveState: true, replace: true });
}

function start(task) {
    completing.value = task.id;
    form.reset();
    form.clearErrors();
}

function complete(task) {
    form.post(route('absence-call-tasks.complete', task.id), {
        preserveScroll: true,
        onSuccess: () => (completing.value = null),
    });
}

function telUrl(phone) {
    const digits = (phone ?? '').replace(/[^\d+]/g, '');

    return digits ? `tel:${digits}` : null;
}
</script>

<template>
    <Head title="Llamadas por inasistencia" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Llamadas por inasistencia</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div v-if="page.props.flash?.success" class="rounded-xl border border-emerald-100 bg-emerald-50 p-4 text-sm text-emerald-700">
                    {{ page.props.flash.success }}
                </div>

                <p class="text-sm text-gray-500">
                    Cada lunes se avisa por la plataforma y por correo al estudiante (y a su acudiente) que faltó a clase la semana anterior.
                    Si después de dos avisos seguidos vuelve a faltar, aparece aquí para llamarlo.
                </p>

                <nav class="flex gap-2">
                    <button
                        v-for="(label, key) in { pendiente: 'Pendientes', hecha: 'Hechas' }"
                        :key="key"
                        type="button"
                        class="rounded-full border px-4 py-1.5 text-sm font-medium"
                        :class="filters.status === key ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-gray-700 hover:bg-slate-50'"
                        @click="filterBy(key)"
                    >
                        {{ label }}
                    </button>
                </nav>

                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white">
                    <ul class="divide-y divide-slate-100">
                        <li v-for="task in tasks.data" :key="task.id" class="space-y-3 p-5 text-sm">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-gray-900">Llamar estudiante código {{ task.student.code }}</p>
                                    <p class="text-gray-700">{{ task.student.name }}</p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Avisos enviados:
                                        <template v-for="(notice, index) in task.last_notices" :key="notice.week_start">
                                            semana del {{ notice.week_start }} ({{ notice.absences }} falta{{ notice.absences === 1 ? '' : 's' }})<template v-if="index < task.last_notices.length - 1">, </template>
                                        </template>
                                    </p>
                                    <p v-if="task.outcome" class="mt-1 text-gray-700">
                                        <span class="font-medium">{{ task.outcome }}</span><template v-if="task.notes"> · {{ task.notes }}</template>
                                        <span class="text-xs text-gray-500"> · {{ task.completed_at }} por {{ task.completed_by }}</span>
                                    </p>
                                </div>
                                <div class="flex flex-col items-end gap-1 text-sm">
                                    <a v-if="telUrl(task.student.phone)" :href="telUrl(task.student.phone)" class="font-medium text-indigo-600 hover:text-indigo-800">
                                        Estudiante: {{ task.student.phone }}
                                    </a>
                                    <a v-if="telUrl(task.student.guardian_phone)" :href="telUrl(task.student.guardian_phone)" class="font-medium text-indigo-600 hover:text-indigo-800">
                                        Acudiente<template v-if="task.student.guardian_name"> ({{ task.student.guardian_name }})</template>: {{ task.student.guardian_phone }}
                                    </a>
                                    <span v-if="!task.student.phone && !task.student.guardian_phone" class="text-gray-400">Sin teléfono registrado</span>
                                </div>
                            </div>

                            <PrimaryButton v-if="filters.status === 'pendiente' && completing !== task.id" type="button" @click="start(task)">Registrar llamada</PrimaryButton>

                            <form v-if="completing === task.id" class="space-y-3 rounded-xl bg-slate-50 p-4" @submit.prevent="complete(task)">
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label :for="`outcome-${task.id}`" class="text-sm font-medium text-gray-700">Resultado</label>
                                        <select :id="`outcome-${task.id}`" v-model="form.outcome" class="mt-1 block w-full rounded-xl border-slate-200 text-sm">
                                            <option v-for="(label, key) in outcomes" :key="key" :value="key">{{ label }}</option>
                                        </select>
                                        <InputError class="mt-1" :message="form.errors.outcome" />
                                    </div>
                                    <div>
                                        <label :for="`notes-${task.id}`" class="text-sm font-medium text-gray-700">Nota</label>
                                        <input :id="`notes-${task.id}`" v-model="form.notes" maxlength="1000" class="mt-1 block w-full rounded-xl border-slate-200 text-sm" />
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <PrimaryButton :disabled="form.processing">Guardar</PrimaryButton>
                                    <SecondaryButton type="button" @click="completing = null">Cancelar</SecondaryButton>
                                </div>
                            </form>
                        </li>
                        <li v-if="tasks.data.length === 0" class="p-5 text-sm text-gray-500">
                            {{ filters.status === 'pendiente' ? 'No hay llamadas pendientes.' : 'Todavía no se han registrado llamadas.' }}
                        </li>
                    </ul>
                </div>

                <div v-if="tasks.links.length > 3" class="flex flex-wrap gap-2">
                    <Link
                        v-for="link in tasks.links"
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
