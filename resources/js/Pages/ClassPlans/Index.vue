<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import LevelOptions from '@/Components/LevelOptions.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useTranslations } from '@/i18n';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    plans: Array,
    levels: Array,
    teachers: Array,
    canCreate: Boolean,
    filters: Object,
});

const page = usePage();
const { t, intl } = useTranslations();

const monthLabel = computed(() => {
    const [year, month] = props.filters.month.split('-').map(Number);

    return new Date(year, month - 1, 1).toLocaleDateString(intl(), { month: 'long', year: 'numeric' });
});

function shiftMonth(offset) {
    const [year, month] = props.filters.month.split('-').map(Number);
    const date = new Date(year, month - 1 + offset, 1);
    visit({ month: `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}` });
}

function visit(changes) {
    const params = { ...props.filters, ...changes };
    router.get(route('class-plans.index'), Object.fromEntries(Object.entries(params).filter(([, value]) => value)), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}

const planningOpen = ref(false);
const editing = ref(null);

const form = useForm({
    date: '',
    title: '',
    level_id: '',
    level_topic_id: '',
    objectives: '',
    activities: '',
    resources: '',
    notes: '',
});

const topics = computed(() => props.levels.find((level) => level.id === Number(form.level_id))?.topics ?? []);

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.date = new Date().toISOString().slice(0, 10);
    planningOpen.value = true;
}

function openEdit(plan) {
    editing.value = plan;
    form.clearErrors();
    Object.assign(form, {
        date: plan.date,
        title: plan.title,
        level_id: plan.level_id ?? '',
        level_topic_id: plan.level_topic_id ?? '',
        objectives: plan.objectives ?? '',
        activities: plan.activities ?? '',
        resources: plan.resources ?? '',
        notes: plan.notes ?? '',
    });
    planningOpen.value = true;
}

function onLevelChange() {
    if (!topics.value.some((topic) => topic.id === Number(form.level_topic_id))) {
        form.level_topic_id = '';
    }
}

function submit() {
    const options = { preserveScroll: true, onSuccess: () => (planningOpen.value = false) };
    const payload = (data) => ({ ...data, level_id: data.level_id || null, level_topic_id: data.level_topic_id || null });

    if (editing.value) {
        form.transform(payload).put(route('class-plans.update', editing.value.id), options);
    } else {
        form.transform(payload).post(route('class-plans.store'), options);
    }
}

function destroy(plan) {
    if (confirm(t('¿Eliminar la planeación ":title"?', { title: plan.title }))) {
        router.delete(route('class-plans.destroy', plan.id), { preserveScroll: true });
    }
}

function formatDate(date) {
    return new Date(`${date}T00:00:00`).toLocaleDateString(intl(), { weekday: 'long', day: 'numeric', month: 'long' });
}

const sections = [
    ['objectives', 'Objetivos'],
    ['activities', 'Actividades'],
    ['resources', 'Recursos'],
    ['notes', 'Observaciones'],
];

const fieldClasses = 'mt-1 block w-full rounded-xl border-gray-200 text-sm focus:border-indigo-500 focus:ring-indigo-500';
</script>

<template>
    <Head :title="$t('Planeación de clases')" />

    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $t('Planeación de clases') }}</h2>
        </template>

        <div class="py-2 sm:py-6">
            <div class="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                <div v-if="page.props.flash?.success" class="rounded-2xl bg-emerald-50 p-4 text-sm text-emerald-700">{{ page.props.flash.success }}</div>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200/80 bg-white p-4">
                    <div class="flex items-center gap-2">
                        <button type="button" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm hover:bg-gray-50" :aria-label="$t('Mes anterior')" @click="shiftMonth(-1)">←</button>
                        <span class="min-w-40 text-center text-sm font-semibold capitalize text-gray-900">{{ monthLabel }}</span>
                        <button type="button" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm hover:bg-gray-50" :aria-label="$t('Mes siguiente')" @click="shiftMonth(1)">→</button>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <select
                            v-if="teachers.length"
                            :value="filters.teacher_id ?? ''"
                            class="rounded-xl border-gray-200 text-sm"
                            aria-label="Teacher"
                            @change="visit({ teacher_id: $event.target.value })"
                        >
                            <option value="">{{ $t('Todos los teachers') }}</option>
                            <option v-for="teacher in teachers" :key="teacher.id" :value="teacher.id">{{ teacher.name }}</option>
                        </select>
                        <PrimaryButton v-if="canCreate" type="button" @click="openCreate">{{ $t('Nueva planeación') }}</PrimaryButton>
                    </div>
                </div>

                <article v-for="plan in plans" :key="plan.id" class="rounded-2xl border border-gray-200/80 bg-white p-5 text-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium capitalize text-indigo-600">{{ formatDate(plan.date) }}</p>
                            <h3 class="mt-0.5 text-base font-semibold text-gray-900">{{ plan.title }}</h3>
                            <p class="text-gray-500">
                                <template v-if="!canCreate">{{ plan.teacher }} · </template>
                                {{ plan.level ?? $t('Sin nivel') }}<template v-if="plan.topic"> · {{ plan.topic }}</template>
                            </p>
                        </div>
                        <div v-if="plan.can_edit" class="flex gap-3">
                            <button type="button" class="font-medium text-indigo-600 hover:text-indigo-800" @click="openEdit(plan)">{{ $t('Editar') }}</button>
                            <button type="button" class="font-medium text-rose-600 hover:text-rose-800" @click="destroy(plan)">{{ $t('Eliminar') }}</button>
                        </div>
                    </div>
                    <dl class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <template v-for="[field, label] in sections" :key="field">
                            <div v-if="plan[field]">
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $t(label) }}</dt>
                                <dd class="mt-0.5 whitespace-pre-line text-gray-700">{{ plan[field] }}</dd>
                            </div>
                        </template>
                    </dl>
                </article>

                <p v-if="plans.length === 0" class="rounded-2xl border border-dashed border-gray-300 bg-white/60 p-8 text-center text-sm text-gray-500">
                    {{ $t('No hay planeaciones en este mes.') }}
                </p>
            </div>
        </div>

        <Modal :show="planningOpen" max-width="2xl" @close="planningOpen = false">
            <form class="space-y-4 p-6" @submit.prevent="submit">
                <h3 class="text-lg font-semibold text-gray-900">{{ editing ? $t('Editar planeación') : $t('Nueva planeación') }}</h3>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="plan_date" class="text-sm font-medium text-gray-700">{{ $t('Fecha de la clase') }}</label>
                        <input id="plan_date" v-model="form.date" type="date" required :class="fieldClasses" />
                        <InputError class="mt-1" :message="form.errors.date" />
                    </div>
                    <div>
                        <label for="plan_title" class="text-sm font-medium text-gray-700">{{ $t('Título') }}</label>
                        <input id="plan_title" v-model="form.title" type="text" required maxlength="255" :class="fieldClasses" />
                        <InputError class="mt-1" :message="form.errors.title" />
                    </div>
                    <div>
                        <label for="plan_level" class="text-sm font-medium text-gray-700">{{ $t('Nivel') }}</label>
                        <select id="plan_level" v-model="form.level_id" :class="fieldClasses" @change="onLevelChange">
                            <option value="">{{ $t('Sin nivel') }}</option>
                            <LevelOptions :levels="levels" />
                        </select>
                        <InputError class="mt-1" :message="form.errors.level_id" />
                    </div>
                    <div>
                        <label for="plan_topic" class="text-sm font-medium text-gray-700">{{ $t('Tema') }}</label>
                        <select id="plan_topic" v-model="form.level_topic_id" :class="fieldClasses" :disabled="topics.length === 0">
                            <option value="">{{ $t('Sin tema') }}</option>
                            <option v-for="topic in topics" :key="topic.id" :value="topic.id">{{ topic.name }}</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.level_topic_id" />
                    </div>
                </div>

                <div v-for="[field, label] in sections" :key="field">
                    <label :for="`plan_${field}`" class="text-sm font-medium text-gray-700">{{ $t(label) }}</label>
                    <textarea :id="`plan_${field}`" v-model="form[field]" rows="3" :class="fieldClasses" />
                    <InputError class="mt-1" :message="form.errors[field]" />
                </div>

                <div class="flex justify-end gap-3">
                    <SecondaryButton type="button" @click="planningOpen = false">{{ $t('Cancelar') }}</SecondaryButton>
                    <PrimaryButton :disabled="form.processing">{{ $t('Guardar') }}</PrimaryButton>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
