<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    observations: Object,
    students: Array,
    areas: Object,
    filters: Object,
});

const page = usePage();
const selectClasses = 'mt-1 block w-full rounded-xl border-slate-200 text-sm shadow-sm shadow-slate-100 focus:border-indigo-500 focus:ring-indigo-500';

const form = useForm({
    student_id: props.filters.student_id ?? '',
    area: props.filters.area || 'cartera',
    body: '',
});

const studentSearch = ref('');
const selectedStudent = computed(() => props.students.find((student) => student.id === form.student_id) ?? null);
const matchingStudents = computed(() => {
    const term = studentSearch.value.trim().toLowerCase();

    if (term.length < 2) {
        return [];
    }

    return props.students
        .filter((student) => student.name.toLowerCase().includes(term) || (student.code ?? '').toLowerCase().includes(term))
        .slice(0, 8);
});

function chooseStudent(student) {
    form.student_id = student.id;
    studentSearch.value = '';
}

function submit() {
    form.post(route('student-observations.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset('body'),
    });
}

const filters = reactive({ area: props.filters.area, search: props.filters.search, student_id: props.filters.student_id });
let searchTimer = null;

function applyFilters() {
    router.get(route('student-observations.index'), Object.fromEntries(Object.entries(filters).filter(([, value]) => value)), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}

function onSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 300);
}

function showStudent(student) {
    filters.student_id = student.id;
    filters.search = '';
    form.student_id = student.id;
    applyFilters();
}

function clearStudent() {
    filters.student_id = null;
    applyFilters();
}

const filteredStudent = computed(() => props.students.find((student) => student.id === props.filters.student_id) ?? null);

function destroy(observation) {
    if (confirm('¿Eliminar esta observación?')) {
        router.delete(route('student-observations.destroy', observation.id), { preserveScroll: true });
    }
}

const areaClasses = { cartera: 'bg-amber-50 text-amber-700', programacion: 'bg-sky-50 text-sky-700' };
</script>

<template>
    <Head title="Observaciones" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Observaciones por área</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div v-if="page.props.flash?.success" class="rounded-xl border border-emerald-100 bg-emerald-50 p-4 text-sm text-emerald-700">{{ page.props.flash.success }}</div>

                <form class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-6" @submit.prevent="submit">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">Nueva observación</h3>
                        <p class="text-sm text-gray-500">Notas internas del personal administrativo. Los estudiantes no las ven.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="relative sm:col-span-2">
                            <InputLabel for="observation_student" value="Estudiante" />
                            <div v-if="selectedStudent" class="mt-1 flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm">
                                <span>{{ selectedStudent.name }} <span class="text-gray-500">· {{ selectedStudent.code }}</span></span>
                                <button type="button" class="text-gray-500 hover:text-gray-800" @click="form.student_id = ''">Cambiar</button>
                            </div>
                            <template v-else>
                                <TextInput id="observation_student" v-model="studentSearch" class="mt-1 block w-full" placeholder="Escribe al menos 2 letras del nombre o el código" autocomplete="off" />
                                <ul v-if="matchingStudents.length" class="absolute z-10 mt-1 w-full overflow-hidden rounded-xl border border-slate-200 bg-white text-sm shadow-lg">
                                    <li v-for="student in matchingStudents" :key="student.id">
                                        <button type="button" class="block w-full px-3 py-2 text-left hover:bg-slate-50" @click="chooseStudent(student)">
                                            {{ student.name }} <span class="text-gray-500">· {{ student.code }}</span>
                                        </button>
                                    </li>
                                </ul>
                            </template>
                            <InputError class="mt-1" :message="form.errors.student_id" />
                        </div>
                        <div>
                            <InputLabel for="observation_area" value="Área" />
                            <select id="observation_area" v-model="form.area" :class="selectClasses">
                                <option v-for="(label, key) in areas" :key="key" :value="key">{{ label }}</option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.area" />
                        </div>
                    </div>
                    <div>
                        <InputLabel for="observation_body" value="Observación" />
                        <textarea id="observation_body" v-model="form.body" rows="3" maxlength="2000" :class="selectClasses" />
                        <InputError class="mt-1" :message="form.errors.body" />
                    </div>
                    <PrimaryButton :disabled="form.processing || !form.student_id">Guardar</PrimaryButton>
                </form>

                <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-4">
                    <div class="flex gap-1 rounded-xl bg-slate-100 p-1 text-sm">
                        <button
                            v-for="(label, key) in { '': 'Todas', ...areas }"
                            :key="key"
                            type="button"
                            class="rounded-lg px-3 py-1.5 font-medium"
                            :class="filters.area === key ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-800'"
                            @click="filters.area = key; applyFilters()"
                        >
                            {{ label }}
                        </button>
                    </div>
                    <div v-if="filteredStudent" class="flex items-center gap-2 rounded-xl bg-indigo-50 px-3 py-2 text-sm text-indigo-700">
                        {{ filteredStudent.name }}
                        <button type="button" class="font-semibold" aria-label="Quitar filtro de estudiante" @click="clearStudent">×</button>
                    </div>
                    <div v-else class="min-w-48 flex-1">
                        <TextInput v-model="filters.search" class="block w-full" placeholder="Buscar por estudiante o código" aria-label="Buscar por estudiante" @input="onSearch" />
                    </div>
                </div>

                <ul class="divide-y divide-slate-100 rounded-2xl border border-slate-200/80 bg-white">
                    <li v-for="observation in observations.data" :key="observation.id" class="px-5 py-4 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" class="font-semibold text-gray-900 hover:text-indigo-700" @click="showStudent(observation.student)">{{ observation.student.name }}</button>
                                <span class="text-gray-500">{{ observation.student.code }}</span>
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="areaClasses[observation.area]">{{ areas[observation.area] }}</span>
                            </div>
                            <button v-if="observation.can_delete" type="button" class="text-xs font-medium text-rose-600 hover:text-rose-800" @click="destroy(observation)">Eliminar</button>
                        </div>
                        <p class="mt-1 whitespace-pre-line text-gray-700">{{ observation.body }}</p>
                        <p class="mt-1 text-xs text-gray-400">{{ observation.author ?? 'Usuario eliminado' }} · {{ observation.created_at }}</p>
                    </li>
                    <li v-if="observations.data.length === 0" class="px-5 py-8 text-center text-sm text-gray-500">No hay observaciones.</li>
                </ul>

                <div v-if="observations.links.length > 3" class="flex flex-wrap gap-2">
                    <Link
                        v-for="link in observations.links"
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
