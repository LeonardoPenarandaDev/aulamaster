<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    classSession: Object,
    levels: Array,
    topics: { type: Array, default: () => [] },
    skills: { type: Object, default: () => ({}) },
    teachers: Array,
    classrooms: Array,
});

const form = useForm({
    level_id: props.classSession.level_id,
    level_topic_id: props.classSession.level_topic_id ?? null,
    skill: props.classSession.skill ?? null,
    teacher_id: props.classSession.teacher_id,
    classroom_id: props.classSession.classroom_id,
    modality: props.classSession.modality ?? 'presencial',
    meeting_url: props.classSession.meeting_url ?? '',
    date: props.classSession.date,
    start_time: props.classSession.start_time,
    end_time: props.classSession.end_time,
    status: props.classSession.status,
    notes: props.classSession.notes,
    // Si se abrió desde el calendario, se vuelve al calendario al guardar.
    return_to: new URLSearchParams(window.location.search).get('return_to'),
});

/**
 * Temas del nivel global de la clase (los comparten sus intensidades).
 */
const levelTopics = computed(() => {
    const level = props.levels.find((item) => item.id === Number(form.level_id));

    return level ? props.topics.filter((topic) => topic.course_id === level.course_id && topic.class_group === level.class_group) : [];
});

watch(() => form.level_id, () => {
    if (!levelTopics.value.some((topic) => topic.id === form.level_topic_id)) {
        form.level_topic_id = null;
    }
});

/**
 * Docentes que dictan el nivel global de la clase. Si no hay ninguno
 * asignado (o se pide), se muestran todos.
 */
const showAllTeachers = ref(false);

const levelTeachers = computed(() => {
    const level = props.levels.find((item) => item.id === Number(form.level_id));
    if (!level) {
        return [];
    }

    const groupLevelIds = props.levels
        .filter((item) => item.course_id === level.course_id && item.class_group === level.class_group)
        .map((item) => item.id);

    return props.teachers.filter((teacher) => teacher.level_ids.some((id) => groupLevelIds.includes(id)));
});

const teacherOptions = computed(() => {
    const options = showAllTeachers.value || levelTeachers.value.length === 0 ? props.teachers : levelTeachers.value;
    const selected = props.teachers.find((teacher) => teacher.id === form.teacher_id);

    return selected && !options.includes(selected) ? [selected, ...options] : options;
});

function submit() {
    form.put(route('class-sessions.update', props.classSession.id));
}
</script>

<template>
    <Head title="Editar clase" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Editar clase
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-6">
                    <form @submit.prevent="submit" class="space-y-6">
                        <div>
                            <InputLabel for="level_id" value="Curso / Nivel" />
                            <select id="level_id" v-model="form.level_id" class="mt-1 block w-full rounded-xl border-slate-200 text-sm shadow-sm shadow-slate-100 focus:border-indigo-500 focus:ring-indigo-500">
                                <option v-for="level in levels" :key="level.id" :value="level.id">{{ level.name }}</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.level_id" />
                        </div>

                        <div>
                            <InputLabel for="level_topic_id" value="Tema de la clase" />
                            <select id="level_topic_id" v-model="form.level_topic_id" class="mt-1 block w-full rounded-xl border-slate-200 text-sm shadow-sm shadow-slate-100 focus:border-indigo-500 focus:ring-indigo-500">
                                <option :value="null">Sin tema</option>
                                <option v-for="(topic, index) in levelTopics" :key="topic.id" :value="topic.id">{{ index + 1 }}. {{ topic.name }}</option>
                            </select>
                            <p v-if="levelTopics.length === 0" class="mt-1 text-xs text-gray-500">
                                Este nivel todavía no tiene temas. Agrégalos en el módulo Temas (menú Académico).
                            </p>
                            <InputError class="mt-2" :message="form.errors.level_topic_id" />
                        </div>

                        <div>
                            <InputLabel for="skill" value="Habilidad que se trabaja" />
                            <select id="skill" v-model="form.skill" class="mt-1 block w-full rounded-xl border-slate-200 text-sm shadow-sm shadow-slate-100 focus:border-indigo-500 focus:ring-indigo-500">
                                <option :value="null">Sin definir</option>
                                <option v-for="(label, key) in skills" :key="key" :value="key">{{ label }}</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.skill" />
                        </div>

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div>
                                <InputLabel for="teacher_id" value="Profesor" />
                                <select id="teacher_id" v-model="form.teacher_id" class="mt-1 block w-full rounded-xl border-slate-200 text-sm shadow-sm shadow-slate-100 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option :value="null">Sin docente (asignar después)</option>
                                    <option v-for="teacher in teacherOptions" :key="teacher.id" :value="teacher.id">{{ teacher.name }}</option>
                                </select>
                                <label v-if="levelTeachers.length > 0" class="mt-2 flex items-center gap-2 text-xs text-gray-600">
                                    <input v-model="showAllTeachers" type="checkbox" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                    Ver todos los docentes (se muestran solo los que dictan este nivel)
                                </label>
                                <p v-else class="mt-2 text-xs text-gray-500">Ningún docente tiene asignado este nivel; se muestran todos.</p>
                                <InputError class="mt-2" :message="form.errors.teacher_id" />
                            </div>

                            <div>
                                <InputLabel for="classroom_id" value="Aula" />
                                <select id="classroom_id" v-model="form.classroom_id" class="mt-1 block w-full rounded-xl border-slate-200 text-sm shadow-sm shadow-slate-100 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option v-for="classroom in classrooms" :key="classroom.id" :value="classroom.id">{{ classroom.name }}</option>
                                </select>
                                <InputError class="mt-2" :message="form.errors.classroom_id" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div>
                                <InputLabel for="modality" value="Modalidad" />
                                <select id="modality" v-model="form.modality" class="mt-1 block w-full rounded-xl border-slate-200 text-sm shadow-sm shadow-slate-100 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="presencial">Presencial</option>
                                    <option value="virtual">Virtual (Meet)</option>
                                </select>
                                <InputError class="mt-2" :message="form.errors.modality" />
                                <p v-if="form.modality === 'virtual'" class="mt-1 text-xs text-gray-500">Las clases virtuales no ocupan el aula seleccionada.</p>
                            </div>

                            <div v-if="form.modality === 'virtual'">
                                <InputLabel for="meeting_url" value="Enlace de la reunión (opcional)" />
                                <TextInput id="meeting_url" type="url" v-model="form.meeting_url" class="mt-1 block w-full" placeholder="https://meet.google.com/..." />
                                <InputError class="mt-2" :message="form.errors.meeting_url" />
                                <p class="mt-1 text-xs text-gray-500">El profesor también puede publicarlo desde su panel el día de la clase.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                            <div>
                                <InputLabel for="date" value="Fecha" />
                                <TextInput id="date" type="date" v-model="form.date" class="mt-1 block w-full" required />
                                <InputError class="mt-2" :message="form.errors.date" />
                            </div>

                            <div>
                                <InputLabel for="start_time" value="Hora de inicio" />
                                <TextInput id="start_time" type="time" v-model="form.start_time" class="mt-1 block w-full" required />
                                <InputError class="mt-2" :message="form.errors.start_time" />
                            </div>

                            <div>
                                <InputLabel for="end_time" value="Hora de finalización" />
                                <TextInput id="end_time" type="time" v-model="form.end_time" class="mt-1 block w-full" required />
                                <InputError class="mt-2" :message="form.errors.end_time" />
                            </div>
                        </div>

                        <div>
                            <InputLabel for="status" value="Estado" />
                            <select id="status" v-model="form.status" class="mt-1 block w-full rounded-xl border-slate-200 text-sm shadow-sm shadow-slate-100 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="programada">Programada</option>
                                <option value="dictada">Dictada</option>
                                <option value="cancelada">Cancelada</option>
                                <option value="reprogramada">Reprogramada</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.status" />
                        </div>

                        <div>
                            <InputLabel for="notes" value="Observaciones" />
                            <textarea
                                id="notes"
                                v-model="form.notes"
                                rows="3"
                                class="mt-1 block w-full rounded-xl border-slate-200 text-sm shadow-sm shadow-slate-100 focus:border-indigo-500 focus:ring-indigo-500"
                            ></textarea>
                            <InputError class="mt-2" :message="form.errors.notes" />
                        </div>

                        <div class="flex items-center gap-4">
                            <PrimaryButton :disabled="form.processing">Guardar</PrimaryButton>
                            <Link :href="route('class-sessions.index')">
                                <SecondaryButton type="button">Cancelar</SecondaryButton>
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
