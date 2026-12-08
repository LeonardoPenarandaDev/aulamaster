<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
    students: Object,
    counts: Object,
    usageLabels: Object,
    filters: Object,
});

const filters = reactive({ ...props.filters });
let searchTimer = null;

function applyFilters() {
    router.get(route('platform-usage.index'), Object.fromEntries(Object.entries(filters).filter(([, value]) => value)), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}

function onSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 300);
}

function toggleUsage(usage) {
    filters.usage = filters.usage === usage ? '' : usage;
    applyFilters();
}

const usageClasses = {
    activo: 'text-emerald-700',
    inactivo: 'text-amber-700',
    nunca: 'text-rose-700',
    sin_cuenta: 'text-gray-500',
};
</script>

<template>
    <Head title="Uso de la plataforma" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Uso de la plataforma</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <button
                        v-for="(label, usage) in usageLabels"
                        :key="usage"
                        type="button"
                        class="rounded-2xl border bg-white p-5 text-left transition"
                        :class="filters.usage === usage ? 'border-indigo-400 ring-2 ring-indigo-100' : 'border-slate-200/80 hover:border-slate-300'"
                        @click="toggleUsage(usage)"
                    >
                        <p class="text-2xl font-bold tabular-nums" :class="usageClasses[usage]">{{ counts[usage] }}</p>
                        <p class="mt-1 text-sm text-gray-600">{{ label }}</p>
                    </button>
                </div>
                <p class="-mt-2 text-xs text-gray-500">Cuenta los estudiantes {{ filters.status === 'activo' ? 'activos' : 'inactivos' }} de la institución. Toca una tarjeta para filtrar la lista.</p>

                <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-4">
                    <div class="min-w-48 flex-1">
                        <label for="usage_search" class="text-sm font-medium text-gray-700">Buscar</label>
                        <TextInput id="usage_search" v-model="filters.search" class="mt-1 block w-full" placeholder="Nombre o código" @input="onSearch" />
                    </div>
                    <div>
                        <label for="usage_status" class="text-sm font-medium text-gray-700">Estudiantes</label>
                        <select id="usage_status" v-model="filters.status" class="mt-1 block rounded-xl border-slate-200 text-sm" @change="applyFilters">
                            <option value="activo">Activos</option>
                            <option value="inactivo">Inactivos</option>
                        </select>
                    </div>
                    <div>
                        <label for="usage_filter" class="text-sm font-medium text-gray-700">Uso</label>
                        <select id="usage_filter" v-model="filters.usage" class="mt-1 block rounded-xl border-slate-200 text-sm" @change="applyFilters">
                            <option value="">Todos</option>
                            <option v-for="(label, usage) in usageLabels" :key="usage" :value="usage">{{ label }}</option>
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                                <th class="px-4 py-3 font-medium">Estudiante</th>
                                <th class="px-4 py-3 font-medium">Último inicio de sesión</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="student in students.data" :key="student.id">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900">{{ student.name }}</p>
                                    <p class="text-xs text-gray-500">{{ student.code }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <template v-if="!student.has_account"><span class="text-gray-500">Sin acceso a la plataforma</span></template>
                                    <template v-else-if="student.last_login_at">
                                        <span :class="student.days_since_login > 30 ? 'text-amber-700' : 'text-gray-900'">{{ student.last_login_at }}</span>
                                        <span class="text-xs text-gray-500"> · hace {{ student.days_since_login }} {{ student.days_since_login === 1 ? 'día' : 'días' }}</span>
                                    </template>
                                    <span v-else class="text-rose-700">Nunca ha ingresado</span>
                                    <span v-if="student.has_account && !student.account_active" class="ml-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">cuenta desactivada</span>
                                </td>
                            </tr>
                            <tr v-if="students.data.length === 0">
                                <td colspan="2" class="px-4 py-6 text-center text-gray-500">No hay estudiantes para estos filtros.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="students.links.length > 3" class="flex flex-wrap gap-2">
                    <Link
                        v-for="link in students.links"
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
