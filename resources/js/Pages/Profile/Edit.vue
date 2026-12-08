<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, router, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    managesOwnCredentials: {
        type: Boolean,
        default: true,
    },
});

const page = usePage();

function switchLocale(locale) {
    router.patch(route('locale.update'), { locale }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="$t('Mi perfil')" />

    <AppLayout>
        <template #header>
            <h2
                class="text-xl font-semibold leading-tight text-gray-800"
            >
                {{ $t('Mi perfil') }}
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-screen-2xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div
                    class="bg-white p-4 shadow sm:rounded-lg sm:p-8"
                >
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-xl"
                    />
                </div>

                <section v-if="page.props.locales" class="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                    <h2 class="text-lg font-medium text-gray-900">{{ $t('Idioma') }}</h2>
                    <p class="mt-1 text-sm text-gray-600">{{ $t('Elige el idioma en el que ves la plataforma.') }}</p>
                    <div class="mt-4 flex max-w-xs gap-2">
                        <button
                            v-for="(label, code) in page.props.locales"
                            :key="code"
                            type="button"
                            class="flex-1 rounded-xl border px-4 py-2 text-sm font-medium"
                            :class="page.props.locale === code ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-gray-200 text-gray-600 hover:bg-gray-50'"
                            :aria-pressed="page.props.locale === code"
                            @click="switchLocale(code)"
                        >
                            {{ label }}
                        </button>
                    </div>
                </section>

                <template v-if="managesOwnCredentials">
                    <div
                        class="bg-white p-4 shadow sm:rounded-lg sm:p-8"
                    >
                        <UpdatePasswordForm class="max-w-xl" />
                    </div>

                    <div
                        class="bg-white p-4 shadow sm:rounded-lg sm:p-8"
                    >
                        <DeleteUserForm class="max-w-xl" />
                    </div>
                </template>

                <div
                    v-else
                    class="bg-white p-4 text-sm text-gray-600 shadow sm:rounded-lg sm:p-8"
                >
                    {{ $t('Tu contraseña la administra el instituto. Si la olvidaste o necesitas cambiarla, escríbenos y te asignamos una nueva.') }}
                </div>
            </div>
        </div>
    </AppLayout>
</template>
