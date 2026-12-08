<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import PortalCard from '@/Components/Portal/PortalCard.vue';
import PortalStat from '@/Components/Portal/PortalStat.vue';
import StudentAvatar from '@/Components/StudentAvatar.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Estado de cuenta e informe académico de un estudiante, en modo de
 * consulta para su titular (parte 19 del plan de mejoras).
 */
const props = defineProps({
    student: Object,
    account: Object,
    pendingPayments: Array,
    paidPayments: Array,
    enrollments: Array,
    attendance: Object,
    recentClasses: Array,
    topics: Array,
});

function money(value) {
    return `$${Number(value).toLocaleString('es-CO', { maximumFractionDigits: 0 })}`;
}

const seenTopics = computed(() => props.topics.filter((topic) => topic.times > 0).length);

const enrollmentStatus = {
    pendiente: 'Pendiente',
    activa: 'En curso',
    en_recuperacion: 'En recuperación',
    extendida: 'Extendida',
    aprobada: 'Aprobado',
};
const classStatus = { presente: 'Asistió', ausente: 'Faltó', excusado: 'Excusado' };
const classStatusClasses = { presente: 'text-emerald-700', ausente: 'text-rose-700', excusado: 'text-amber-700' };
</script>

<template>
    <Head :title="student.name" />

    <AppLayout>
        <template #header>
            <Link :href="route('dashboard')" class="text-sm font-normal text-gray-500 hover:text-gray-800">← Mis estudiantes</Link>
            <div class="mt-2 flex items-center gap-3">
                <StudentAvatar :name="student.name" :photo-url="student.photo_url" />
                <h2>{{ student.name }}</h2>
            </div>
        </template>

        <div class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <PortalStat label="Saldo pendiente" :value="money(Math.max(0, account.balance))" icon="wallet" />
                <PortalStat label="Total pagado" :value="money(account.total_paid)" icon="check-circle" />
                <PortalStat label="Asistencias" :value="attendance.present" :hint="`${attendance.absent} faltas · ${attendance.excused} excusas`" icon="calendar" />
            </div>

            <PortalCard title="Pagos pendientes">
                <ul v-if="pendingPayments.length" class="divide-y divide-gray-100">
                    <li v-for="payment in pendingPayments" :key="payment.id" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                        <div>
                            <p class="font-medium text-gray-900">{{ payment.concept }}</p>
                            <p class="text-gray-500">Fecha límite: {{ payment.due_date ?? '—' }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-semibold tabular-nums text-gray-900">{{ money(payment.amount) }}</span>
                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                :class="payment.status === 'vencido' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700'"
                            >
                                {{ payment.status === 'vencido' ? 'Vencido' : 'Por pagar' }}
                            </span>
                        </div>
                    </li>
                </ul>
                <p v-else class="text-sm text-emerald-700">Está al día. ¡Gracias!</p>
            </PortalCard>

            <PortalCard v-if="paidPayments.length" title="Últimos pagos">
                <ul class="divide-y divide-gray-100">
                    <li v-for="payment in paidPayments" :key="payment.id" class="flex flex-wrap items-center justify-between gap-3 py-2 text-sm">
                        <span class="text-gray-700">{{ payment.concept }} <span class="text-gray-400">· {{ payment.paid_at }}</span></span>
                        <span class="tabular-nums text-gray-900">{{ money(payment.amount) }}</span>
                    </li>
                </ul>
            </PortalCard>

            <PortalCard title="Informe académico">
                <div v-for="enrollment in enrollments" :key="enrollment.id" class="border-b border-gray-100 py-4 first:pt-0 last:border-0 last:pb-0">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="font-semibold text-gray-900">{{ enrollment.level }}</p>
                        <span class="text-xs font-medium text-gray-500">{{ enrollmentStatus[enrollment.status] ?? enrollment.status }}</span>
                    </div>
                    <p class="text-sm text-gray-500">
                        Inicio {{ enrollment.start_date ?? '—' }} · {{ enrollment.hours }} horas
                        <template v-if="enrollment.next_exam_date"> · próximo examen {{ enrollment.next_exam_date }}</template>
                    </p>
                    <div class="mt-2 h-2 rounded-full bg-gray-100">
                        <div class="h-2 rounded-full bg-indigo-500" :style="{ width: `${Math.min(100, enrollment.progress)}%` }" />
                    </div>
                    <ul v-if="enrollment.results.length" class="mt-3 space-y-1 text-sm">
                        <li v-for="(result, index) in enrollment.results" :key="index" class="flex flex-wrap justify-between gap-2">
                            <span class="text-gray-700">{{ result.evaluation }} <span class="text-gray-400">· {{ result.date }}</span></span>
                            <span :class="result.result === 'aprobado' ? 'text-emerald-700' : 'text-rose-700'">
                                {{ result.grade }} · {{ result.result === 'aprobado' ? 'Aprobado' : 'Reprobado' }}
                            </span>
                        </li>
                    </ul>
                </div>
                <p v-if="enrollments.length === 0" class="text-sm text-gray-500">Todavía no tiene niveles registrados.</p>
            </PortalCard>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <PortalCard title="Temas del nivel" :subtitle="topics.length ? `${seenTopics} de ${topics.length} vistos` : null">
                    <ul v-if="topics.length" class="divide-y divide-gray-100">
                        <li v-for="topic in topics" :key="topic.id" class="flex items-center justify-between gap-3 py-2 text-sm">
                            <span class="text-gray-700">{{ topic.name }}</span>
                            <span class="text-xs font-semibold" :class="topic.times > 0 ? 'text-emerald-700' : 'text-gray-400'">{{ topic.times > 0 ? 'Visto' : 'Pendiente' }}</span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-gray-500">Sin temas para mostrar.</p>
                </PortalCard>

                <PortalCard title="Últimas clases">
                    <ul v-if="recentClasses.length" class="divide-y divide-gray-100">
                        <li v-for="(item, index) in recentClasses" :key="index" class="flex items-center justify-between gap-3 py-2 text-sm">
                            <span class="text-gray-700">{{ item.date }}<span v-if="item.topic" class="text-gray-400"> · {{ item.topic }}</span></span>
                            <span class="text-xs font-semibold" :class="classStatusClasses[item.status]">{{ classStatus[item.status] ?? item.status }}</span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-gray-500">Todavía no hay clases registradas.</p>
                </PortalCard>
            </div>
        </div>
    </AppLayout>
</template>
