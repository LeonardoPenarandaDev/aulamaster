<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    roles: Object,
    areas: Array,
});

const badges = {
    completo: { label: 'Completo', classes: 'bg-emerald-50 text-emerald-700' },
    consulta: { label: 'Consulta', classes: 'bg-sky-50 text-sky-700' },
};
</script>

<template>
    <Head title="Permisos" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Permisos por rol</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
                <section class="space-y-3 rounded-2xl border border-slate-200/80 bg-white p-6 text-sm text-gray-700">
                    <h3 class="text-base font-semibold text-gray-900">Cómo se ajustan los permisos</h3>
                    <p>Cada persona tiene un <strong>rol</strong> y el rol define qué secciones puede usar. Esta tabla muestra lo que permite cada rol hoy:</p>
                    <ul class="list-disc space-y-1 pl-5">
                        <li><strong>Personal administrativo</strong> (administrador, coordinador, cajero, secretaria): el rol se asigna o se cambia en <Link :href="route('staff-users.index')" class="font-medium text-indigo-600 hover:text-indigo-800">Sistema → Usuarios del personal</Link>. Desde ahí también se desactiva una cuenta.</li>
                        <li><strong>Teachers</strong>: reciben el rol al crearles el acceso en <Link :href="route('teachers.index')" class="font-medium text-indigo-600 hover:text-indigo-800">Personas → Profesores</Link>.</li>
                        <li><strong>Estudiantes</strong>: reciben el rol al crearles el acceso al portal desde su ficha en Personas → Estudiantes.</li>
                    </ul>
                    <p class="text-gray-500">Cambiar lo que puede hacer un rol (por ejemplo, que la secretaria registre pagos) es un ajuste del sistema: pídelo al equipo de desarrollo indicando el rol y la sección.</p>
                </section>

                <div class="flex flex-wrap gap-4 text-xs text-gray-600">
                    <span class="inline-flex items-center gap-2"><span class="rounded-full px-2 py-0.5 font-semibold" :class="badges.completo.classes">Completo</span> ve, crea y modifica</span>
                    <span class="inline-flex items-center gap-2"><span class="rounded-full px-2 py-0.5 font-semibold" :class="badges.consulta.classes">Consulta</span> solo ve</span>
                    <span class="inline-flex items-center gap-2"><span class="text-gray-300">—</span> sin acceso</span>
                </div>

                <div class="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                                <th class="px-4 py-3 font-medium">Sección</th>
                                <th v-for="(label, role) in roles" :key="role" class="px-3 py-3 text-center font-medium">{{ label }}</th>
                            </tr>
                        </thead>
                        <tbody v-for="area in areas" :key="area.area" class="border-t border-slate-100">
                            <tr>
                                <th :colspan="Object.keys(roles).length + 1" class="bg-slate-50 px-4 py-2 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">{{ area.area }}</th>
                            </tr>
                            <tr v-for="module in area.modules" :key="module.label" class="border-t border-slate-100">
                                <td class="px-4 py-2 text-gray-900">{{ module.label }}</td>
                                <td v-for="(label, role) in roles" :key="role" class="px-3 py-2 text-center">
                                    <span v-if="module.access[role]" class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="badges[module.access[role]].classes">
                                        {{ badges[module.access[role]].label }}
                                    </span>
                                    <span v-else class="text-gray-300">—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
