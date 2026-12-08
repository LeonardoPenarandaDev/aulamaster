<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import LevelOptions from '@/Components/LevelOptions.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    audiences: Object,
    levels: Array,
    people: Array,
    announcements: Array,
});

const page = usePage();

const form = useForm({
    title: '',
    body: '',
    audience: 'estudiantes',
    level_id: '',
    user_ids: [],
    send_email: false,
});

const selectClasses = 'mt-1 block w-full rounded-xl border-slate-200 text-sm shadow-sm shadow-slate-100 focus:border-indigo-500 focus:ring-indigo-500';

const search = ref('');
const matchingPeople = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (term.length < 2) {
        return [];
    }

    return props.people
        .filter((person) => !form.user_ids.includes(person.id))
        .filter((person) => person.name.toLowerCase().includes(term) || person.email.toLowerCase().includes(term))
        .slice(0, 8);
});

const selectedPeople = computed(() => props.people.filter((person) => form.user_ids.includes(person.id)));

function addPerson(person) {
    form.user_ids.push(person.id);
    search.value = '';
}

function removePerson(person) {
    form.user_ids = form.user_ids.filter((id) => id !== person.id);
}

function submit() {
    form.post(route('announcements.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <Head title="Mensajes" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Mensajes</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div v-if="page.props.flash?.success" class="rounded-xl border border-emerald-100 bg-emerald-50 p-4 text-sm text-emerald-700">
                    {{ page.props.flash.success }}
                </div>

                <form class="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-6" @submit.prevent="submit">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">Nuevo mensaje</h3>
                        <p class="mt-1 text-sm text-gray-500">Llega al centro de notificaciones de cada persona (la campana) y, si lo marcas, también a su correo.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel for="audience" value="Para" />
                            <select id="audience" v-model="form.audience" :class="selectClasses">
                                <option v-for="(label, key) in audiences" :key="key" :value="key">{{ label }}</option>
                            </select>
                            <InputError class="mt-1" :message="form.errors.audience" />
                        </div>

                        <div v-if="form.audience === 'nivel'">
                            <InputLabel for="level_id" value="Nivel" />
                            <select id="level_id" v-model="form.level_id" :class="selectClasses">
                                <option value="" disabled>Elige un nivel</option>
                                <LevelOptions :levels="levels" />
                            </select>
                            <InputError class="mt-1" :message="form.errors.level_id" />
                        </div>
                    </div>

                    <div v-if="form.audience === 'personas'">
                        <InputLabel for="people_search" value="Buscar estudiantes o teachers" />
                        <TextInput id="people_search" v-model="search" class="mt-1 block w-full" placeholder="Escribe al menos 2 letras del nombre o el correo" autocomplete="off" />
                        <ul v-if="matchingPeople.length" class="mt-1 divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white text-sm">
                            <li v-for="person in matchingPeople" :key="person.id">
                                <button type="button" class="flex w-full items-center justify-between px-3 py-2 text-left hover:bg-slate-50" @click="addPerson(person)">
                                    <span>{{ person.name }} <span class="text-gray-400">· {{ person.email }}</span></span>
                                    <span class="text-xs text-gray-500">{{ person.role }}</span>
                                </button>
                            </li>
                        </ul>
                        <div v-if="selectedPeople.length" class="mt-2 flex flex-wrap gap-2">
                            <span v-for="person in selectedPeople" :key="person.id" class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-3 py-1 text-sm text-indigo-800">
                                {{ person.name }}
                                <button type="button" class="text-indigo-500 hover:text-indigo-900" :aria-label="`Quitar a ${person.name}`" @click="removePerson(person)">✕</button>
                            </span>
                        </div>
                        <InputError class="mt-1" :message="form.errors.user_ids" />
                    </div>

                    <div>
                        <InputLabel for="title" value="Asunto" />
                        <TextInput id="title" v-model="form.title" class="mt-1 block w-full" maxlength="150" required />
                        <InputError class="mt-1" :message="form.errors.title" />
                    </div>

                    <div>
                        <InputLabel for="body" value="Mensaje" />
                        <textarea id="body" v-model="form.body" rows="6" maxlength="5000" :class="selectClasses" required />
                        <p class="mt-1 text-xs text-gray-500">Deja una línea en blanco para separar párrafos.</p>
                        <InputError class="mt-1" :message="form.errors.body" />
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input v-model="form.send_email" type="checkbox" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                        Enviar también por correo
                    </label>

                    <PrimaryButton :disabled="form.processing">Enviar mensaje</PrimaryButton>
                </form>

                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white">
                    <header class="border-b border-slate-100 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Mensajes enviados</h3>
                    </header>
                    <ul class="divide-y divide-slate-100">
                        <li v-for="announcement in announcements" :key="announcement.id" class="px-6 py-4 text-sm">
                            <p class="font-medium text-gray-900">{{ announcement.title }}</p>
                            <p class="mt-1 whitespace-pre-line text-gray-600">{{ announcement.body }}</p>
                            <p class="mt-2 text-xs text-gray-500">
                                {{ announcement.audience }}<template v-if="announcement.level"> · {{ announcement.level }}</template>
                                · {{ announcement.recipients_count }} destinatario(s)
                                <template v-if="announcement.send_email"> · con correo</template>
                                · {{ announcement.created_at }}<template v-if="announcement.created_by"> por {{ announcement.created_by }}</template>
                            </p>
                        </li>
                        <li v-if="announcements.length === 0" class="px-6 py-4 text-sm text-gray-500">Todavía no se han enviado mensajes.</li>
                    </ul>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
