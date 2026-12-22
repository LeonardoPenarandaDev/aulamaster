<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    settings: Object,
});

const page = usePage();

const form = useForm({
    name: props.settings.name,
    tax_id: props.settings.tax_id,
    address: props.settings.address,
    phone: props.settings.phone,
    email: props.settings.email,
    letterhead_text: props.settings.letterhead_text ?? '',
    city: props.settings.city,
    website: props.settings.website,
    academic_program_name: props.settings.academic_program_name,
    signer_name: props.settings.signer_name,
    signer_title: props.settings.signer_title,
    signer_email: props.settings.signer_email,
    payment_due_day: props.settings.payment_due_day ?? 5,
    late_fee_percentage: props.settings.late_fee_percentage ?? 0,
    payment_reminder_days: props.settings.payment_reminder_days ?? 2,
    overdue_alert_days: props.settings.overdue_alert_days ?? 10,
    privacy_policy: props.settings.privacy_policy ?? '',
    cookies_policy: props.settings.cookies_policy ?? '',
    logo: null,
    student_manual: null,
    remove_student_manual: false,
});

const textareaClasses = 'mt-1 block w-full rounded-xl border-slate-200 text-sm shadow-sm shadow-slate-100 focus:border-indigo-500 focus:ring-indigo-500';

const logoPreview = ref(props.settings.logo_url);

function onLogoChange(event) {
    const file = event.target.files[0] ?? null;
    form.logo = file;
    logoPreview.value = file ? URL.createObjectURL(file) : props.settings.logo_url;
}

function submit() {
    form.post(route('institution-settings.update'), { forceFormData: true });
}
</script>

<template>
    <Head title="Configuración institucional" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Configuración institucional
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
                <div
                    v-if="page.props.flash?.success"
                    class="mb-4 rounded-xl border border-emerald-100 bg-emerald-50 p-4 text-sm text-emerald-700"
                >
                    {{ page.props.flash.success }}
                </div>

                <p class="mb-4 text-sm text-gray-500">
                    El nombre y el logo se muestran en toda la aplicación: barra lateral, inicio de sesión, portal de alumnos y docentes,
                    y la pestaña del navegador. También se usan como membrete de los certificados y contratos.
                </p>

                <div class="rounded-2xl border border-slate-200/80 bg-white p-6">
                    <form @submit.prevent="submit" class="space-y-6">
                        <div>
                            <InputLabel value="Logo" />
                            <div class="mt-2 flex items-center gap-4">
                                <div class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
                                    <img v-if="logoPreview" :src="logoPreview" alt="Logo" class="h-full w-full object-contain" />
                                    <span v-else class="text-xs text-gray-400">Sin logo</span>
                                </div>
                                <input
                                    type="file"
                                    accept="image/*"
                                    @change="onLogoChange"
                                    class="block text-sm text-gray-600 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                                />
                            </div>
                            <InputError class="mt-2" :message="form.errors.logo" />
                        </div>

                        <p class="-mt-2 text-sm text-slate-500">
                            Los colores y el estilo del menú se configuran en
                            <Link :href="route('appearance.edit')" class="font-medium text-indigo-600 hover:text-indigo-800">Sistema → Apariencia</Link>.
                        </p>

                        <div>
                            <InputLabel for="name" value="Nombre del instituto" />
                            <TextInput id="name" type="text" v-model="form.name" class="mt-1 block w-full" required />
                            <InputError class="mt-2" :message="form.errors.name" />
                        </div>

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div>
                                <InputLabel for="tax_id" value="NIT / identificación" />
                                <TextInput id="tax_id" type="text" v-model="form.tax_id" class="mt-1 block w-full" />
                                <InputError class="mt-2" :message="form.errors.tax_id" />
                            </div>
                            <div>
                                <InputLabel for="phone" value="Teléfono" />
                                <TextInput id="phone" type="text" v-model="form.phone" class="mt-1 block w-full" />
                                <InputError class="mt-2" :message="form.errors.phone" />
                            </div>
                        </div>

                        <div>
                            <InputLabel for="address" value="Dirección" />
                            <TextInput id="address" type="text" v-model="form.address" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.address" />
                        </div>

                        <div>
                            <InputLabel for="email" value="Correo" />
                            <TextInput id="email" type="email" v-model="form.email" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.email" />
                        </div>

                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div>
                                <InputLabel for="website" value="Sitio web" />
                                <TextInput id="website" type="text" v-model="form.website" class="mt-1 block w-full" placeholder="Ej: www.institucion.edu.co" />
                                <InputError class="mt-2" :message="form.errors.website" />
                            </div>
                            <div>
                                <InputLabel for="city" value="Ciudad de expedición de las constancias" />
                                <TextInput id="city" type="text" v-model="form.city" class="mt-1 block w-full" placeholder="Ej: San José de Cúcuta" />
                                <InputError class="mt-2" :message="form.errors.city" />
                            </div>
                        </div>

                        <div>
                            <InputLabel for="academic_program_name" value="Programa académico (constancias)" />
                            <TextInput id="academic_program_name" type="text" v-model="form.academic_program_name" class="mt-1 block w-full" placeholder="Ej: Formación académica en inglés" />
                            <p class="mt-1 text-xs text-gray-500">Si se deja vacío se usa el nombre del curso.</p>
                            <InputError class="mt-2" :message="form.errors.academic_program_name" />
                        </div>

                        <div>
                            <InputLabel for="letterhead_text" value="Encabezado legal de las constancias" />
                            <textarea id="letterhead_text" v-model="form.letterhead_text" rows="3" :class="textareaClasses" placeholder="Licencia 1796 del 12 de septiembre de 2013.&#10;Institución para el trabajo y el desarrollo humano." />
                            <p class="mt-1 text-xs text-gray-500">Una línea por renglón; va centrado debajo del nombre de la institución.</p>
                            <InputError class="mt-2" :message="form.errors.letterhead_text" />
                        </div>

                        <div class="grid grid-cols-1 gap-6 border-t border-gray-100 pt-6 sm:grid-cols-2">
                            <div>
                                <InputLabel for="signer_name" value="Nombre de quien firma" />
                                <TextInput id="signer_name" type="text" v-model="form.signer_name" class="mt-1 block w-full" placeholder="Ej: María López" />
                                <InputError class="mt-2" :message="form.errors.signer_name" />
                            </div>
                            <div>
                                <InputLabel for="signer_title" value="Cargo de quien firma" />
                                <TextInput id="signer_title" type="text" v-model="form.signer_title" class="mt-1 block w-full" placeholder="Ej: Directora académica" />
                                <InputError class="mt-2" :message="form.errors.signer_title" />
                            </div>
                            <div class="sm:col-span-2">
                                <InputLabel for="signer_email" value="Correo de quien firma" />
                                <TextInput id="signer_email" type="email" v-model="form.signer_email" class="mt-1 block w-full" placeholder="Si se deja vacío se usa el correo de la institución" />
                                <InputError class="mt-2" :message="form.errors.signer_email" />
                            </div>
                        </div>

                        <div class="border-t border-gray-100 pt-6">
                            <h3 class="text-sm font-medium text-gray-900">Mensualidades y mora</h3>
                            <div class="mt-4 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <InputLabel for="payment_due_day" value="Día límite de pago" />
                                    <TextInput id="payment_due_day" type="number" min="1" max="28" v-model="form.payment_due_day" class="mt-1 block w-full" required />
                                    <InputError class="mt-2" :message="form.errors.payment_due_day" />
                                </div>
                                <div>
                                    <InputLabel for="late_fee_percentage" value="Mora por pago tardío (%)" />
                                    <TextInput id="late_fee_percentage" type="number" min="0" max="100" step="0.01" v-model="form.late_fee_percentage" class="mt-1 block w-full" required />
                                    <p class="mt-1 text-xs text-gray-500">Se suma a la mensualidad que no se pagó hasta el día límite. 0 = sin mora.</p>
                                    <InputError class="mt-2" :message="form.errors.late_fee_percentage" />
                                </div>
                                <div>
                                    <InputLabel for="payment_reminder_days" value="Recordatorio (días antes)" />
                                    <TextInput id="payment_reminder_days" type="number" min="0" max="10" v-model="form.payment_reminder_days" class="mt-1 block w-full" required />
                                    <InputError class="mt-2" :message="form.errors.payment_reminder_days" />
                                </div>
                                <div>
                                    <InputLabel for="overdue_alert_days" value="Alerta al admin (días de mora)" />
                                    <TextInput id="overdue_alert_days" type="number" min="1" max="60" v-model="form.overdue_alert_days" class="mt-1 block w-full" required />
                                    <InputError class="mt-2" :message="form.errors.overdue_alert_days" />
                                </div>
                            </div>
                            <p class="mt-2 text-xs text-gray-500">
                                La mensualidad se genera el día 1 y vence el día límite. Al día siguiente pasa a "vencido" y el estudiante queda
                                bloqueado hasta pagar o tener un acuerdo de pago.
                            </p>
                        </div>

                        <div class="border-t border-gray-100 pt-6">
                            <h3 class="text-sm font-medium text-gray-900">Manual del estudiante</h3>
                            <p class="mt-1 text-xs text-gray-500">PDF de máximo 5 MB. Los estudiantes lo ven en su portal y se envía con los documentos de la matrícula.</p>
                            <div class="mt-3 flex flex-wrap items-center gap-4">
                                <a
                                    v-if="settings.student_manual_url && !form.remove_student_manual"
                                    :href="settings.student_manual_url"
                                    target="_blank"
                                    class="text-sm font-medium text-indigo-600 hover:text-indigo-800"
                                >
                                    Ver manual actual
                                </a>
                                <input
                                    type="file"
                                    accept="application/pdf"
                                    class="block text-sm text-gray-600 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                                    @input="form.student_manual = $event.target.files[0] ?? null"
                                />
                                <label v-if="settings.student_manual_url" class="flex items-center gap-2 text-sm text-gray-600">
                                    <input v-model="form.remove_student_manual" type="checkbox" class="rounded border-gray-300 text-rose-600 focus:ring-rose-500" />
                                    Quitar el manual
                                </label>
                            </div>
                            <InputError class="mt-2" :message="form.errors.student_manual" />
                        </div>

                        <div class="border-t border-gray-100 pt-6">
                            <h3 class="text-sm font-medium text-gray-900">Políticas</h3>
                            <p class="mt-1 text-xs text-gray-500">
                                Las políticas se activan cuando escribes su texto. Con la política de tratamiento de datos publicada, cada usuario
                                debe aceptarla con una casilla al entrar. Si cambias el texto, todos deben aceptarla de nuevo.
                            </p>
                            <div class="mt-4">
                                <InputLabel for="privacy_policy" value="Política de tratamiento de datos personales (Habeas Data)" />
                                <textarea id="privacy_policy" v-model="form.privacy_policy" rows="8" :class="textareaClasses" placeholder="Pega aquí el texto aprobado por el abogado. Deja una línea en blanco entre párrafos." />
                                <p v-if="settings.privacy_policy_updated_at" class="mt-1 text-xs text-gray-500">
                                    Vigente desde el {{ new Date(settings.privacy_policy_updated_at).toLocaleString('es-CO') }} ·
                                    <a :href="route('policies.show', 'datos-personales')" target="_blank" class="text-indigo-600 hover:text-indigo-800">ver publicada</a>
                                </p>
                                <InputError class="mt-2" :message="form.errors.privacy_policy" />
                            </div>
                            <div class="mt-4">
                                <InputLabel for="cookies_policy" value="Política de cookies" />
                                <textarea id="cookies_policy" v-model="form.cookies_policy" rows="5" :class="textareaClasses" />
                                <InputError class="mt-2" :message="form.errors.cookies_policy" />
                            </div>
                        </div>

                        <PrimaryButton :disabled="form.processing">Guardar</PrimaryButton>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
