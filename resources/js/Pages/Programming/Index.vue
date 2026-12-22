<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/**
 * Programación del día en el formato de la institución ("ARCHIVO UNIFICADO
 * PARA PROGRAMACIÓN"): cada clase es "E1: 9(1)" —nivel, número del tema y
 * cuántas veces se ha dictado— con la habilidad y su color.
 */
const props = defineProps({
    date: String,
    dateLabel: String,
    skills: Object,
    sessions: Array,
    classrooms: Object,
    teachers: Array,
    hours: Array,
});

const view = ref('aulas');
const selectedDate = ref(props.date);

const SHIFTS = [
    { key: 'manana', label: 'Mañana' },
    { key: 'tarde', label: 'Tarde' },
    { key: 'noche', label: 'Noche' },
];

const blocks = computed(() => [
    { key: 'presencial', label: 'Presencial', rooms: props.classrooms.presencial },
    { key: 'virtual', label: 'Virtual', rooms: props.classrooms.virtual },
]);

/**
 * Filas de un bloque: por jornada, una fila por hora de inicio.
 */
function blockRows(modality) {
    return SHIFTS.map((shift) => {
        const sessions = props.sessions.filter((session) => session.modality === modality && session.shift === shift.key);
        const slots = [...new Set(sessions.map((session) => session.start_time))].sort();

        return { ...shift, slots: slots.length ? slots : [null] };
    });
}

function roomSessions(modality, roomId, slot) {
    return props.sessions.filter((session) => session.modality === modality && session.classroom_id === roomId && session.start_time === slot);
}

const unassigned = computed(() => props.sessions.filter((session) => !session.teacher_id));

const teacherColumns = computed(() => [
    ...props.teachers,
    ...(unassigned.value.length ? [{ id: null, name: 'Sin docente' }] : []),
]);

function teacherSessions(teacherId, hour) {
    return props.sessions.filter((session) => session.teacher_id === teacherId && session.start_hour <= hour && hour < Math.max(session.end_hour, session.start_hour + 1));
}

function cardStyle(session) {
    // Color claro fijo (también en modo oscuro): el texto de la tarjeta queda oscuro.
    return { backgroundColor: session.color ?? '#E2E8F0' };
}

function hourLabel(hour) {
    return `${String(hour).padStart(2, '0')}:00`;
}

function goTo(date) {
    router.get(route('programming.index'), { date }, { preserveState: false });
}

function shiftDay(days) {
    const next = new Date(`${props.date}T12:00:00`);
    next.setDate(next.getDate() + days);
    goTo(next.toISOString().slice(0, 10));
}
</script>

<template>
    <Head title="Programación" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Programación</h2>
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <Link :href="route('class-sessions.import.create')" class="rounded-xl border border-slate-200 bg-white px-3 py-2 font-medium text-gray-700 hover:bg-slate-50">Importar programación</Link>
                    <Link :href="route('class-sessions.create')" class="rounded-xl bg-indigo-600 px-3 py-2 font-medium text-white hover:bg-indigo-700">Nueva clase</Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-screen-2xl space-y-5 px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-slate-50" @click="shiftDay(-1)">←</button>
                        <input v-model="selectedDate" type="date" class="rounded-xl border-slate-200 text-sm shadow-sm shadow-slate-100 focus:border-indigo-500 focus:ring-indigo-500" @change="goTo(selectedDate)" />
                        <button type="button" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-slate-50" @click="shiftDay(1)">→</button>
                        <p class="ml-1 text-base font-semibold uppercase text-gray-900">{{ dateLabel }}</p>
                    </div>
                    <div class="flex rounded-xl border border-slate-200 bg-white p-1 text-sm">
                        <button
                            v-for="option in [{ key: 'aulas', label: 'Por aula' }, { key: 'teachers', label: 'Por teacher' }]"
                            :key="option.key"
                            type="button"
                            class="rounded-lg px-3 py-1.5 font-medium"
                            :class="view === option.key ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-slate-50'"
                            @click="view = option.key"
                        >
                            {{ option.label }}
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 text-xs text-gray-600">
                    <span class="font-medium">Habilidades:</span>
                    <span v-for="(skill, key) in skills" :key="key" class="flex items-center gap-1.5">
                        <span class="h-3 w-5 rounded border border-black/10" :style="{ backgroundColor: skill.color }" />
                        {{ skill.label }}
                    </span>
                    <span class="text-gray-400">· «E1: 9(1)» = nivel E1, tema 9, primera vez que se dicta.</span>
                </div>

                <p v-if="sessions.length === 0" class="rounded-2xl border border-slate-200/80 bg-white p-6 text-sm text-gray-500">
                    No hay clases programadas para este día.
                </p>

                <!-- Por aula: presencial y virtual, por jornada -->
                <div v-if="view === 'aulas'" class="grid grid-cols-1 gap-5 xl:grid-cols-2">
                    <section v-for="block in blocks" :key="block.key" class="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white">
                        <h3 class="border-b border-slate-100 bg-sky-50 px-4 py-2 text-center text-sm font-bold uppercase tracking-wide text-sky-800">{{ block.label }}</h3>
                        <p v-if="block.rooms.length === 0" class="px-4 py-6 text-center text-sm text-gray-500">Sin clases {{ block.key === 'virtual' ? 'virtuales' : 'presenciales' }}.</p>
                        <table v-else class="w-full min-w-max border-collapse text-sm">
                            <thead>
                                <tr class="text-xs uppercase tracking-wide text-gray-500">
                                    <th class="w-24 border-b border-slate-100 px-3 py-2 text-left font-medium">Jornada</th>
                                    <th v-for="room in block.rooms" :key="room.id" class="border-b border-l border-slate-100 px-3 py-2 text-left font-medium">{{ room.name }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template v-for="shift in blockRows(block.key)" :key="shift.key">
                                    <tr v-for="(slot, index) in shift.slots" :key="`${shift.key}-${slot}`" :class="index === 0 ? 'border-t-2 border-slate-200' : ''">
                                        <td class="border-b border-slate-100 px-3 py-2 align-top">
                                            <p v-if="index === 0" class="text-xs font-bold uppercase text-gray-900">{{ shift.label }}</p>
                                            <p v-if="slot" class="text-xs tabular-nums text-gray-500">{{ slot }}</p>
                                        </td>
                                        <td v-for="room in block.rooms" :key="room.id" class="border-b border-l border-slate-100 p-1.5 align-top">
                                            <Link
                                                v-for="session in roomSessions(block.key, room.id, slot)"
                                                :key="session.id"
                                                :href="route('class-sessions.edit', session.id)"
                                                class="on-level-color mb-1 block rounded-lg border border-black/10 px-2 py-1.5 text-xs text-gray-900 last:mb-0 hover:opacity-90"
                                                :style="cardStyle(session)"
                                                :title="[session.level, session.topic, session.teacher].filter(Boolean).join(' · ')"
                                            >
                                                <span class="block font-bold">{{ session.label }}</span>
                                                <span v-if="session.skill_label" class="block font-semibold uppercase">{{ session.skill_label }}</span>
                                                <span class="block opacity-75">{{ session.start_time }}–{{ session.end_time }} · {{ session.teacher ?? 'Sin docente' }} · 👥 {{ session.booked_count }}</span>
                                            </Link>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </section>
                </div>

                <!-- Por teacher: una fila por hora -->
                <section v-else class="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white">
                    <table class="w-full min-w-max border-collapse text-sm">
                        <thead>
                            <tr class="text-xs uppercase tracking-wide text-gray-500">
                                <th class="w-20 border-b border-slate-100 px-3 py-2 text-left font-medium">Hora</th>
                                <th v-for="teacher in teacherColumns" :key="teacher.id ?? 'none'" class="border-b border-l border-slate-100 px-3 py-2 text-left font-medium">{{ teacher.name }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="hour in hours" :key="hour">
                                <td class="border-b border-slate-100 px-3 py-2 align-top text-xs font-semibold tabular-nums text-gray-700">{{ hourLabel(hour) }}</td>
                                <td v-for="teacher in teacherColumns" :key="teacher.id ?? 'none'" class="border-b border-l border-slate-100 p-1.5 align-top">
                                    <Link
                                        v-for="session in teacherSessions(teacher.id, hour)"
                                        :key="session.id"
                                        :href="route('class-sessions.edit', session.id)"
                                        class="on-level-color mb-1 block rounded-lg border border-black/10 px-2 py-1 text-xs text-gray-900 last:mb-0 hover:opacity-90"
                                        :style="cardStyle(session)"
                                        :title="[session.level, session.topic, session.classroom].filter(Boolean).join(' · ')"
                                    >
                                        <span class="block font-bold">{{ session.label }}<template v-if="session.modality === 'virtual'"> · V</template></span>
                                        <span v-if="session.skill_label" class="block uppercase">{{ session.skill_label }}</span>
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
