<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import LevelOptions from '@/Components/LevelOptions.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
    enrollments: Object,
    levels: Array,
    filters: Object,
});

const page = usePage();

const filters = reactive({
    level_id: props.filters.level_id ?? '',
    search: props.filters.search ?? '',
    sort: props.filters.sort,
});

let searchTimer = null;

function applyFilters() {
    router.get(route('academic-tracking.index'), {
        level_id: filters.level_id || undefined,
        search: filters.search || undefined,
        sort: filters.sort,
    }, { preserveState: true, preserveScroll: true, replace: true });
}

function onSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 300);
}

function updateExamDate(enrollment, value) {
    router.patch(route('academic-tracking.enrollments.update', enrollment.id), { next_exam_date: value || null }, { preserveScroll: true, preserveState: true });
}

const statusLabels = {
    pendiente: 'Pendiente',
    activa: 'Activa',
    en_recuperacion: 'En recuperación',
    extendida: 'Extendida',
};
</script>

<template>
    <Head title="Seguimiento académico" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Seguimiento académico</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div v-if="page.props.flash?.success" class="rounded-xl border border-emerald-100 bg-emerald-50 p-4 text-sm text-emerald-700">
                    {{ page.props.flash.success }}
                </div>

                <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-4">
                    <div class="min-w-48 flex-1">
                        <label for="search" class="text-sm font-medium text-gray-700">Buscar</label>
                        <TextInput id="search" v-model="filters.search" class="mt-1 block w-full" placeholder="Nombre o código" @input="onSearch" />
                    </div>
                    <div>
                        <label for="level_id" class="text-sm font-medium text-gray-700">Nivel</label>
                        <select id="level_id" v-model="filters.level_id" class="mt-1 block rounded-xl border-slate-200 text-sm" @change="applyFilters">
                            <option value="">Todos</option>
                            <LevelOptions :levels="levels" />
                        </select>
                    </div>
                    <div>
                        <label for="sort" class="text-sm font-medium text-gray-700">Ordenar por</label>
                        <select id="sort" v-model="filters.sort" class="mt-1 block rounded-xl border-slate-200 text-sm" @change="applyFilters">
                            <option value="proximo_examen">Próximo examen</option>
                            <option value="inicio">Fecha de inicio</option>
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                                <th class="px-4 py-3 font-medium">Estudiante</th>
                                <th class="px-4 py-3 font-medium">Nivel</th>
                                <th class="px-4 py-3 font-medium">Inicio</th>
                                <th class="px-4 py-3 font-medium">Próximo examen</th>
                                <th class="px-4 py-3 font-medium">Avance</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="enrollment in enrollments.data" :key="enrollment.id">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900">{{ enrollment.student.name }}</p>
                                    <p class="text-xs text-gray-500">{{ enrollment.student.code }} · {{ statusLabels[enrollment.status] ?? enrollment.status }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="h-3 w-3 rounded-full border border-slate-200" :style="{ backgroundColor: enrollment.level_color }" />
                                        {{ enrollment.level }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ enrollment.start_date ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <input
                                        type="date"
                                        :value="enrollment.next_exam_date"
                                        class="rounded-lg border-slate-200 text-sm"
                                        :aria-label="`Próximo examen de ${enrollment.student.name}`"
                                        @change="updateExamDate(enrollment, $event.target.value)"
                                    />
                                </td>
                                <td class="px-4 py-3 text-gray-700">{{ Math.round(enrollment.progress ?? 0) }}%</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <Link :href="route('academic-tracking.show', enrollment.student.id)" class="font-medium text-indigo-600 hover:text-indigo-800">Ver registro</Link>
                                </td>
                            </tr>
                            <tr v-if="enrollments.data.length === 0">
                                <td colspan="6" class="px-4 py-6 text-center text-gray-500">No hay estudiantes con matrícula en curso para estos filtros.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="enrollments.links.length > 3" class="flex flex-wrap gap-2">
                    <Link
                        v-for="link in enrollments.links"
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
