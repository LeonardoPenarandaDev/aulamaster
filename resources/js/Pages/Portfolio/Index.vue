<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    summary: Object,
});

function money(value) {
    return `$${Number(value).toLocaleString('es-CO', { maximumFractionDigits: 0 })}`;
}

function monthLabel(month) {
    const [year, number] = month.split('-').map(Number);

    return new Date(year, number - 1, 1).toLocaleDateString('es-CO', { month: 'long', year: 'numeric' });
}

const maxAging = computed(() => Math.max(1, ...props.summary.aging.map((row) => row.amount)));
const maxUpcoming = computed(() => Math.max(1, ...props.summary.upcoming_by_month.map((row) => row.amount)));
</script>

<template>
    <Head title="Dashboard de cartera" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Dashboard de cartera</h2>
                <Link :href="route('collections.index')" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Ver cartera en mora →</Link>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-6xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5">
                        <p class="text-sm text-gray-500">Total de cartera</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ money(summary.totals.total) }}</p>
                        <p class="mt-1 text-xs text-gray-500">{{ summary.totals.students }} estudiantes con saldo</p>
                    </div>
                    <div class="rounded-2xl border border-rose-100 bg-rose-50/60 p-5">
                        <p class="text-sm text-rose-700">Vencida</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ money(summary.totals.overdue) }}</p>
                        <p class="mt-1 text-xs text-gray-500">{{ summary.totals.overdue_students }} estudiantes en mora</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5">
                        <p class="text-sm text-gray-500">Por vencer</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ money(summary.totals.upcoming) }}</p>
                        <p class="mt-1 text-xs text-gray-500">Cobros pendientes que aún no vencen</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <section class="rounded-2xl border border-slate-200/80 bg-white p-5">
                        <h3 class="text-base font-semibold text-gray-900">Antigüedad de la cartera vencida</h3>
                        <ul class="mt-4 space-y-3 text-sm">
                            <li v-for="row in summary.aging" :key="row.label">
                                <div class="flex justify-between gap-3">
                                    <span class="text-gray-700">{{ row.label }} <span class="text-gray-400">· {{ row.count }} cobros</span></span>
                                    <span class="font-semibold tabular-nums text-gray-900">{{ money(row.amount) }}</span>
                                </div>
                                <div class="mt-1 h-2 rounded-full bg-slate-100">
                                    <div class="h-2 rounded-full bg-rose-400" :style="{ width: `${(row.amount / maxAging) * 100}%` }" />
                                </div>
                            </li>
                        </ul>
                    </section>

                    <section class="rounded-2xl border border-slate-200/80 bg-white p-5">
                        <h3 class="text-base font-semibold text-gray-900">Por vencer, por mes</h3>
                        <ul v-if="summary.upcoming_by_month.length" class="mt-4 space-y-3 text-sm">
                            <li v-for="row in summary.upcoming_by_month" :key="row.month">
                                <div class="flex justify-between gap-3">
                                    <span class="capitalize text-gray-700">{{ monthLabel(row.month) }}</span>
                                    <span class="font-semibold tabular-nums text-gray-900">{{ money(row.amount) }}</span>
                                </div>
                                <div class="mt-1 h-2 rounded-full bg-slate-100">
                                    <div class="h-2 rounded-full bg-indigo-400" :style="{ width: `${(row.amount / maxUpcoming) * 100}%` }" />
                                </div>
                            </li>
                        </ul>
                        <p v-else class="mt-4 text-sm text-gray-500">No hay cobros pendientes.</p>
                    </section>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <section v-for="[title, rows] in [['Por programa', summary.by_program], ['Por tipo de cobro', summary.by_type]]" :key="title" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white">
                        <h3 class="px-5 pt-5 text-base font-semibold text-gray-900">{{ title }}</h3>
                        <table class="mt-3 min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                                    <th class="px-5 py-2 font-medium"></th>
                                    <th class="px-5 py-2 text-right font-medium">Vencida</th>
                                    <th class="px-5 py-2 text-right font-medium">Por vencer</th>
                                    <th class="px-5 py-2 text-right font-medium">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="row in rows" :key="row.label">
                                    <td class="px-5 py-2 text-gray-900">{{ row.label }}</td>
                                    <td class="px-5 py-2 text-right tabular-nums text-rose-700">{{ money(row.overdue) }}</td>
                                    <td class="px-5 py-2 text-right tabular-nums text-gray-700">{{ money(row.upcoming) }}</td>
                                    <td class="px-5 py-2 text-right font-semibold tabular-nums text-gray-900">{{ money(row.overdue + row.upcoming) }}</td>
                                </tr>
                                <tr v-if="rows.length === 0">
                                    <td colspan="4" class="px-5 py-4 text-center text-gray-500">Sin saldos pendientes.</td>
                                </tr>
                            </tbody>
                        </table>
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
