<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import LevelOptions from '@/Components/LevelOptions.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useTranslations } from '@/i18n';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

const props = defineProps({
    documents: Object,
    levels: Array,
    extensions: Array,
    maxMb: Number,
    filters: Object,
});

const page = usePage();
const { t } = useTranslations();
const fileInput = ref(null);

const form = useForm({
    title: '',
    description: '',
    level_id: '',
    file: null,
});

function submit() {
    form.transform((data) => ({ ...data, level_id: data.level_id || null })).post(route('teacher-documents.store'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
}

const filters = reactive({ level_id: props.filters.level_id ?? '', search: props.filters.search ?? '' });
let searchTimer = null;

function applyFilters() {
    router.get(route('teacher-documents.index'), Object.fromEntries(Object.entries(filters).filter(([, value]) => value)), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}

function onSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 300);
}

function destroy(document) {
    if (confirm(t('¿Eliminar ":title"?', { title: document.title }))) {
        router.delete(route('teacher-documents.destroy', document.id), { preserveScroll: true });
    }
}

function formatSize(bytes) {
    return bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

const fieldClasses = 'mt-1 block w-full rounded-xl border-gray-200 text-sm focus:border-indigo-500 focus:ring-indigo-500';
</script>

<template>
    <Head :title="$t('Documentos académicos')" />

    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $t('Documentos académicos') }}</h2>
        </template>

        <div class="py-2 sm:py-6">
            <div class="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                <div v-if="page.props.flash?.success" class="rounded-2xl bg-emerald-50 p-4 text-sm text-emerald-700">{{ page.props.flash.success }}</div>

                <form class="space-y-4 rounded-2xl border border-gray-200/80 bg-white p-5" @submit.prevent="submit">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">{{ $t('Subir documento') }}</h3>
                        <p class="text-sm text-gray-500">{{ $t('Solo los ven los teachers, el coordinador y el administrador.') }}</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="doc_title" class="text-sm font-medium text-gray-700">{{ $t('Título') }}</label>
                            <input id="doc_title" v-model="form.title" type="text" required maxlength="255" :class="fieldClasses" />
                            <InputError class="mt-1" :message="form.errors.title" />
                        </div>
                        <div>
                            <label for="doc_level" class="text-sm font-medium text-gray-700">{{ $t('Nivel (opcional)') }}</label>
                            <select id="doc_level" v-model="form.level_id" :class="fieldClasses">
                                <option value="">{{ $t('General') }}</option>
                                <LevelOptions :levels="levels" />
                            </select>
                            <InputError class="mt-1" :message="form.errors.level_id" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="doc_description" class="text-sm font-medium text-gray-700">{{ $t('Descripción (opcional)') }}</label>
                            <textarea id="doc_description" v-model="form.description" rows="2" :class="fieldClasses" />
                            <InputError class="mt-1" :message="form.errors.description" />
                        </div>
                        <div class="sm:col-span-2">
                            <label for="doc_file" class="text-sm font-medium text-gray-700">{{ $t('Archivo') }}</label>
                            <input
                                id="doc_file"
                                ref="fileInput"
                                type="file"
                                required
                                :accept="extensions.map((extension) => `.${extension}`).join(',')"
                                class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium"
                                @input="form.file = $event.target.files[0] ?? null"
                            />
                            <p class="mt-1 text-xs text-gray-500">{{ extensions.join(', ').toUpperCase() }} · {{ $t('máximo :size MB', { size: maxMb }) }}.</p>
                            <InputError class="mt-1" :message="form.errors.file" />
                        </div>
                    </div>
                    <PrimaryButton :disabled="form.processing">{{ $t('Subir') }}</PrimaryButton>
                </form>

                <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200/80 bg-white p-4">
                    <div class="min-w-48 flex-1">
                        <label for="doc_search" class="text-sm font-medium text-gray-700">{{ $t('Buscar') }}</label>
                        <input id="doc_search" v-model="filters.search" type="text" :placeholder="$t('Título')" :class="fieldClasses" @input="onSearch" />
                    </div>
                    <div>
                        <label for="doc_filter_level" class="text-sm font-medium text-gray-700">{{ $t('Nivel') }}</label>
                        <select id="doc_filter_level" v-model="filters.level_id" :class="fieldClasses" @change="applyFilters">
                            <option value="">{{ $t('Todos') }}</option>
                            <LevelOptions :levels="levels" />
                        </select>
                    </div>
                </div>

                <ul class="divide-y divide-gray-100 rounded-2xl border border-gray-200/80 bg-white">
                    <li v-for="document in documents.data" :key="document.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm">
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900">{{ document.title }}</p>
                            <p v-if="document.description" class="text-gray-600">{{ document.description }}</p>
                            <p class="text-xs text-gray-500">
                                {{ document.level ?? $t('General') }} · {{ document.file_name }} ({{ formatSize(document.file_size) }}) · {{ document.uploaded_by }} · {{ document.created_at }}
                            </p>
                        </div>
                        <div class="flex gap-3">
                            <a :href="route('teacher-documents.download', document.id)" class="font-medium text-indigo-600 hover:text-indigo-800">{{ $t('Descargar') }}</a>
                            <button v-if="document.can_delete" type="button" class="font-medium text-rose-600 hover:text-rose-800" @click="destroy(document)">{{ $t('Eliminar') }}</button>
                        </div>
                    </li>
                    <li v-if="documents.data.length === 0" class="px-5 py-8 text-center text-sm text-gray-500">{{ $t('No hay documentos.') }}</li>
                </ul>

                <div v-if="documents.links.length > 3" class="flex flex-wrap gap-2">
                    <Link
                        v-for="link in documents.links"
                        :key="link.label"
                        :href="link.url ?? '#'"
                        v-html="link.label"
                        class="rounded-lg border px-3 py-1.5 text-sm"
                        :class="[
                            link.active ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50',
                            !link.url ? 'pointer-events-none opacity-50' : '',
                        ]"
                    />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
