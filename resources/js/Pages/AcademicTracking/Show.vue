<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import StudentAvatar from '@/Components/StudentAvatar.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';

const props = defineProps({
    student: Object,
    enrollments: Array,
    history: Object,
    filters: Object,
});

const page = usePage();

const form = useForm({
    diagnostic_grade: props.student.diagnostic_grade ?? '',
    diagnostic_date: props.student.diagnostic_date ?? '',
    academic_notes: props.student.academic_notes ?? '',
});

function saveRecord() {
    form.patch(route('academic-tracking.students.update', props.student.id), { preserveScroll: true });
}

function updateEnrollment(enrollment, data) {
    router.patch(route('academic-tracking.enrollments.update', enrollment.id), data, { preserveScroll: true });
}

const filters = reactive({ ...props.filters });

function applyFilters() {
    router.get(route('academic-tracking.show', props.student.id), Object.fromEntries(Object.entries(filters).filter(([, value]) => value)), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}

function clearFilters() {
    Object.keys(filters).forEach((key) => (filters[key] = ''));
    applyFilters();
}

const levelOptions = computed(() => props.enrollments.map((enrollment) => ({ id: enrollment.level_id, name: enrollment.level })));

const topicOptions = computed(() => props.history.topics.map((topic) => ({ id: topic.id, name: `${topic.level} · ${topic.name}` })));

const statusLabels = { presente: 'Asistió', ausente: 'Faltó', excusado: 'Excusado' };
const statusClasses = { presente: 'text-emerald-700', ausente: 'text-rose-700', excusado: 'text-amber-700' };

const enrollmentStatus = {
    pendiente: 'Pendiente',
    activa: 'Activa',
    en_recuperacion: 'En recuperación',
    extendida: 'Extendida',
    aprobada: 'Aprobada',
    cancelada: 'Cancelada',
};
</script>

<template>
    <Head :title="`Registro académico · ${student.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Registro académico</h2>
                <Link :href="route('academic-tracking.index')" class="text-sm text-gray-600 hover:text-gray-900">← Volver al seguimiento</Link>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div v-if="page.props.flash?.success" class="rounded-xl border border-emerald-100 bg-emerald-50 p-4 text-sm text-emerald-700">
                    {{ page.props.flash.success }}
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <!-- Datos personales -->
                    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 text-sm">
                        <div class="flex items-center gap-4">
                            <StudentAvatar :name="student.name" :photo-url="student.photo_url" size="lg" />
                            <div>
                                <p class="text-base font-semibold text-gray-900">{{ student.name }}</p>
                                <p class="text-gray-500">{{ student.code }}</p>
                            </div>
                        </div>
                        <dl class="mt-4 space-y-2">
                            <div><dt class="text-xs text-gray-500">Documento</dt><dd>{{ student.document_type }} {{ student.document ?? '—' }}</dd></div>
                            <div><dt class="text-xs text-gray-500">Fecha de nacimiento</dt><dd>{{ student.birth_date ?? '—' }}<template v-if="student.is_minor"> (menor de edad)</template></dd></div>
                            <div><dt class="text-xs text-gray-500">Correo</dt><dd>{{ student.email ?? '—' }}</dd></div>
                            <div><dt class="text-xs text-gray-500">Teléfono</dt><dd>{{ student.phone ?? '—' }}</dd></div>
                            <div><dt class="text-xs text-gray-500">Dirección</dt><dd>{{ student.address ?? '—' }}</dd></div>
                            <div v-if="student.guardian_name">
                                <dt class="text-xs text-gray-500">Acudiente</dt>
                                <dd>{{ student.guardian_name }} · {{ student.guardian_phone ?? 'sin teléfono' }}<br />{{ student.guardian_email }}</dd>
                            </div>
                        </dl>
                    </section>

                    <!-- Diagnóstico y observaciones -->
                    <form class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-6 lg:col-span-2" @submit.prevent="saveRecord">
                        <h3 class="text-base font-semibold text-gray-900">Diagnóstico y observaciones internas</h3>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel for="diagnostic_grade" value="Nota diagnóstica" />
                                <TextInput id="diagnostic_grade" v-model="form.diagnostic_grade" type="number" min="0" max="100" step="0.01" class="mt-1 block w-full" />
                                <InputError class="mt-1" :message="form.errors.diagnostic_grade" />
                            </div>
                            <div>
                                <InputLabel for="diagnostic_date" value="Fecha del diagnóstico" />
                                <TextInput id="diagnostic_date" v-model="form.diagnostic_date" type="date" class="mt-1 block w-full" />
                                <InputError class="mt-1" :message="form.errors.diagnostic_date" />
                            </div>
                        </div>
                        <div>
                            <InputLabel for="academic_notes" value="Observaciones (solo las ve el personal académico)" />
                            <textarea id="academic_notes" v-model="form.academic_notes" rows="4" class="mt-1 block w-full rounded-xl border-slate-200 text-sm" />
                            <InputError class="mt-1" :message="form.errors.academic_notes" />
                        </div>
                        <PrimaryButton :disabled="form.processing">Guardar</PrimaryButton>
                    </form>
                </div>

                <!-- Matrículas, exámenes y certificados -->
                <section class="space-y-4">
                    <h3 class="text-base font-semibold text-gray-900">Niveles, exámenes y certificados</h3>
                    <div v-for="enrollment in enrollments" :key="enrollment.id" class="rounded-2xl border border-slate-200/80 bg-white p-5 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-gray-900">{{ enrollment.level }}</p>
                                <p class="text-gray-500">
                                    {{ enrollmentStatus[enrollment.status] ?? enrollment.status }} · inicio {{ enrollment.start_date ?? '—' }}
                                    <template v-if="enrollment.end_date"> · fin {{ enrollment.end_date }}</template>
                                    · {{ enrollment.hours }} h
                                </p>
                            </div>
                            <label v-if="!['aprobada', 'cancelada'].includes(enrollment.status)" class="flex items-center gap-2 text-gray-700">
                                Próximo examen
                                <input type="date" :value="enrollment.next_exam_date" class="rounded-lg border-slate-200 text-sm" @change="updateEnrollment(enrollment, { next_exam_date: $event.target.value || null })" />
                            </label>
                        </div>

                        <table v-if="enrollment.results.length" class="mt-3 min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                                    <th class="py-1 pr-4 font-medium">Examen</th>
                                    <th class="py-1 pr-4 font-medium">Fecha</th>
                                    <th class="py-1 pr-4 font-medium">Nota</th>
                                    <th class="py-1 font-medium">Resultado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(result, index) in enrollment.results" :key="index">
                                    <td class="py-1 pr-4">{{ result.evaluation }}<span v-if="result.is_recovery" class="text-xs text-gray-500"> (recuperación, intento {{ result.attempt }})</span></td>
                                    <td class="py-1 pr-4">{{ result.date }}</td>
                                    <td class="py-1 pr-4">{{ result.grade }}</td>
                                    <td class="py-1" :class="result.result === 'aprobado' ? 'text-emerald-700' : 'text-rose-700'">{{ result.result === 'aprobado' ? 'Aprobado' : 'Reprobado' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-else class="mt-3 text-gray-500">Sin exámenes presentados.</p>

                        <div v-if="enrollment.certificate" class="mt-3 flex flex-wrap items-center gap-3 rounded-xl bg-slate-50 p-3">
                            <span class="text-gray-700">
                                Certificado:
                                <template v-if="enrollment.certificate.delivered_at">entregado el {{ enrollment.certificate.delivered_at }}</template>
                                <template v-else-if="enrollment.certificate.request_status === 'validado'">pago validado, sin entregar</template>
                                <template v-else-if="enrollment.certificate.requested">solicitado, pendiente de validar el pago</template>
                                <template v-else>no solicitado</template>
                            </span>
                            <button
                                type="button"
                                class="font-medium text-indigo-600 hover:text-indigo-800"
                                @click="updateEnrollment(enrollment, { certificate_delivered: !enrollment.certificate.delivered_at })"
                            >
                                {{ enrollment.certificate.delivered_at ? 'Marcar como no entregado' : 'Marcar como entregado' }}
                            </button>
                        </div>
                    </div>
                    <p v-if="enrollments.length === 0" class="text-sm text-gray-500">El estudiante no tiene matrículas.</p>
                </section>

                <!-- Asistencias y temas vistos -->
                <section class="space-y-4">
                    <h3 class="text-base font-semibold text-gray-900">Asistencias y temas vistos</h3>

                    <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 text-sm">
                        <div>
                            <label for="from" class="text-sm font-medium text-gray-700">Desde</label>
                            <input id="from" v-model="filters.from" type="date" class="mt-1 block rounded-xl border-slate-200 text-sm" />
                        </div>
                        <div>
                            <label for="to" class="text-sm font-medium text-gray-700">Hasta</label>
                            <input id="to" v-model="filters.to" type="date" class="mt-1 block rounded-xl border-slate-200 text-sm" />
                        </div>
                        <div>
                            <label for="history_level" class="text-sm font-medium text-gray-700">Nivel</label>
                            <select id="history_level" v-model="filters.level_id" class="mt-1 block rounded-xl border-slate-200 text-sm">
                                <option value="">Todos</option>
                                <option v-for="level in levelOptions" :key="level.id" :value="level.id">{{ level.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="history_topic" class="text-sm font-medium text-gray-700">Tema</label>
                            <select id="history_topic" v-model="filters.topic_id" class="mt-1 block rounded-xl border-slate-200 text-sm">
                                <option value="">Todos</option>
                                <option v-for="topic in topicOptions" :key="topic.id" :value="topic.id">{{ topic.name }}</option>
                            </select>
                        </div>
                        <PrimaryButton type="button" @click="applyFilters">Filtrar</PrimaryButton>
                        <button type="button" class="text-sm text-gray-500 underline hover:text-gray-800" @click="clearFilters">Limpiar</button>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center text-sm">
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-4"><p class="text-2xl font-semibold text-emerald-700">{{ history.summary.present }}</p><p class="text-gray-500">Asistencias</p></div>
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-4"><p class="text-2xl font-semibold text-rose-700">{{ history.summary.absent }}</p><p class="text-gray-500">Faltas</p></div>
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-4"><p class="text-2xl font-semibold text-amber-700">{{ history.summary.excused }}</p><p class="text-gray-500">Excusas</p></div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white">
                            <h4 class="border-b border-slate-100 px-5 py-3 text-sm font-semibold text-gray-900">Temas vistos</h4>
                            <ul class="divide-y divide-slate-100 text-sm">
                                <li v-for="topic in history.topics" :key="topic.id" class="px-5 py-3">
                                    <p class="font-medium text-gray-900">{{ topic.name }} <span class="text-xs font-normal text-gray-400">· {{ topic.level }}</span></p>
                                    <p class="text-gray-500">{{ topic.times }} {{ topic.times === 1 ? 'vez' : 'veces' }}: {{ topic.dates.join(', ') }}</p>
                                </li>
                                <li v-if="history.topics.length === 0" class="px-5 py-3 text-gray-500">No hay temas vistos con estos filtros.</li>
                            </ul>
                        </div>
                        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white">
                            <h4 class="border-b border-slate-100 px-5 py-3 text-sm font-semibold text-gray-900">Clases</h4>
                            <ul class="max-h-[32rem] divide-y divide-slate-100 overflow-y-auto text-sm">
                                <li v-for="(attendance, index) in history.attendances" :key="index" class="flex items-center justify-between gap-3 px-5 py-2">
                                    <span>
                                        {{ attendance.date }} · {{ attendance.level }}
                                        <span v-if="attendance.topic" class="text-gray-500"> · {{ attendance.topic }}</span>
                                    </span>
                                    <span class="font-medium" :class="statusClasses[attendance.status]">{{ statusLabels[attendance.status] ?? attendance.status }}</span>
                                </li>
                                <li v-if="history.attendances.length === 0" class="px-5 py-3 text-gray-500">No hay clases registradas con estos filtros.</li>
                            </ul>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
