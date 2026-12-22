<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import Icon from '@/Components/Icon.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

// Panel del personal administrativo. Alumnos y docentes tienen su propio
// inicio en el portal (Portal/StudentDashboard y Portal/TeacherDashboard).
defineProps({
    stats: { type: Object, default: null },
});

const userName = computed(() => usePage().props.auth.user.name);
const today = computed(() =>
    new Intl.DateTimeFormat('es-CO', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date()),
);

const adminCards = [
    { key: 'active_students', label: 'Estudiantes activos', icon: 'users', color: 'indigo' },
    { key: 'active_courses', label: 'Cursos activos', icon: 'book', color: 'violet' },
    { key: 'teachers', label: 'Profesores', icon: 'teacher', color: 'sky' },
    { key: 'classrooms', label: 'Aulas', icon: 'building', color: 'sky' },
    { key: 'classes_today', label: 'Clases del día', icon: 'calendar', color: 'indigo' },
    { key: 'attendances_today', label: 'Asistencias de hoy', icon: 'check-circle', color: 'emerald' },
    { key: 'pending_evaluations', label: 'Evaluaciones pendientes', icon: 'clipboard', color: 'amber' },
    { key: 'students_in_recovery', label: 'Estudiantes en recuperación', icon: 'refresh', color: 'amber' },
    { key: 'students_with_overdue_payments', label: 'Estudiantes con mora', icon: 'alert-triangle', color: 'rose' },
];

function money(value) {
    return Number(value).toLocaleString('es-CO');
}
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Dashboard
                </h2>
                <Link
                    v-if="$page.props.auth.roles?.includes('admin')"
                    :href="route('announcements.index')"
                    class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    Enviar mensaje
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-screen-2xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="rounded-2xl bg-gradient-to-br from-indigo-700 via-indigo-600 to-accent-500 px-6 py-7 text-white sm:px-8">
                    <p class="text-sm font-medium text-indigo-100 capitalize">{{ today }}</p>
                    <h3 class="mt-1 text-2xl font-bold">Hola, {{ userName }} 👋</h3>
                </div>

                <!-- Dashboard administrativo -->
                <template v-if="stats">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5 dark:from-emerald-500/15 dark:to-zinc-900 sm:col-span-2 lg:col-span-1">
                            <div class="flex items-center gap-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                                    <Icon name="coins" class="h-6 w-6" />
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-emerald-700">Ingresos del periodo</p>
                                    <p class="mt-0.5 text-2xl font-bold tabular-nums text-gray-900">${{ money(stats.income_this_month) }}</p>
                                </div>
                            </div>
                        </div>
                        <StatCard
                            v-for="card in adminCards"
                            :key="card.key"
                            :label="card.label"
                            :value="stats[card.key]"
                            :icon="card.icon"
                            :color="card.color"
                        />
                    </div>

                    <section v-if="stats.students_by_program" class="rounded-2xl border border-slate-200/80 bg-white p-5">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h3 class="text-base font-semibold text-gray-900">Estudiantes activos por programa</h3>
                            <Link :href="route('courses.index')" class="text-xs text-gray-500 hover:text-gray-800">El programa se asigna en cada curso</Link>
                        </div>
                        <div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
                            <div v-for="program in stats.students_by_program" :key="program.key" class="rounded-xl bg-slate-50 p-4">
                                <p class="text-2xl font-bold tabular-nums text-gray-900">{{ program.count }}</p>
                                <p class="text-sm text-gray-600">{{ program.label }}</p>
                            </div>
                        </div>
                    </section>
                </template>

                <div v-else class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white">
                    <div class="p-6 text-gray-900">
        Tu perfil todavía no está vinculado a un registro de estudiante o profesor, así que no
                        hay un panel para mostrar. Pide al administrador que te asocie desde su panel.
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
