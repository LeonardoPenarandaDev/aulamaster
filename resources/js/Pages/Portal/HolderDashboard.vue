<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import PortalCard from '@/Components/Portal/PortalCard.vue';
import PortalEmptyState from '@/Components/Portal/PortalEmptyState.vue';
import StudentAvatar from '@/Components/StudentAvatar.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Inicio del titular (parte 19 del plan de mejoras): sus estudiantes, con
 * el estado de cuenta y el avance de cada uno.
 */
const props = defineProps({
    students: Array,
});

const page = usePage();
const firstName = computed(() => page.props.auth.user.name.split(' ')[0]);
const pendingStudents = computed(() => props.students.filter((student) => student.next_payment));

function money(value) {
    return `$${Number(value).toLocaleString('es-CO', { maximumFractionDigits: 0 })}`;
}

const accountStatus = {
    al_dia: { label: 'Al día', classes: 'bg-emerald-50 text-emerald-700' },
    pendiente: { label: 'Pago pendiente', classes: 'bg-amber-50 text-amber-700' },
    vencido: { label: 'Pago vencido', classes: 'bg-rose-50 text-rose-700' },
};
</script>

<template>
    <Head :title="$t('Inicio')" />

    <AppLayout>
        <template #header>
            <h2>{{ $t('Hola, :name', { name: firstName }) }}</h2>
        </template>

        <div class="space-y-4">
            <div v-if="pendingStudents.length" class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm text-amber-800">
                <p class="font-semibold">{{ $t('Un recordatorio amable') }}</p>
                <p v-for="student in pendingStudents" :key="student.id" class="mt-1">
                    {{ student.next_payment.status === 'vencido' ? $t('Está pendiente') : $t('Próximo a vencer') }}:
                    {{ $t(':concept de :student por :amount', { concept: student.next_payment.concept, student: student.name, amount: money(student.next_payment.amount) }) }}<template v-if="student.next_payment.due_date">{{ $t(', con fecha límite el :date', { date: student.next_payment.due_date }) }}</template>.
                </p>
                <p class="mt-2 text-amber-700">{{ $t('Si ya pagaste, no tienes que hacer nada. ¡Gracias!') }}</p>
            </div>

            <PortalEmptyState
                v-if="students.length === 0"
                icon="users"
                :title="$t('Todavía no tienes estudiantes asociados')"
                :text="$t('Comunícate con la institución para que te den acceso a la información de tus estudiantes.')"
            />

            <Link
                v-for="student in students"
                :key="student.id"
                :href="route('holder-students.show', student.id)"
                class="block rounded-2xl border border-gray-200/80 bg-white p-5 transition hover:border-gray-300"
            >
                <div class="flex flex-wrap items-center gap-4">
                    <StudentAvatar :name="student.name" :photo-url="student.photo_url" />
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-gray-900">{{ student.name }}</p>
                        <p class="text-sm text-gray-500">{{ student.level ?? $t('Sin nivel en curso') }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="accountStatus[student.account.status].classes">
                        {{ $t(accountStatus[student.account.status].label) }}
                    </span>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-500">{{ $t('Saldo pendiente') }}</p>
                        <p class="font-semibold tabular-nums text-gray-900">{{ money(Math.max(0, student.account.balance)) }}</p>
                    </div>
                    <div v-if="student.progress !== null">
                        <p class="text-gray-500">{{ $t('Avance del nivel') }}</p>
                        <div class="mt-1.5 h-2 rounded-full bg-gray-100">
                            <div class="h-2 rounded-full bg-indigo-500" :style="{ width: `${Math.min(100, student.progress)}%` }" />
                        </div>
                        <p class="mt-1 text-xs text-gray-500">{{ student.progress }}%</p>
                    </div>
                </div>
                <p class="mt-3 text-sm font-medium text-indigo-600">{{ $t('Ver estado de cuenta e informe académico') }} →</p>
            </Link>

            <PortalCard v-if="students.length" padded>
                <p class="text-sm text-gray-500">{{ $t('Esta es una vista de consulta. Para pagos, acuerdos o cambios de horario, comunícate con la institución.') }}</p>
            </PortalCard>
        </div>
    </AppLayout>
</template>
