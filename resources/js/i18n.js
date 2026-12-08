import { usePage } from '@inertiajs/vue3';

/**
 * Traducción del portal (parte 20 del plan de mejoras). La clave es el texto
 * en español, como en los archivos JSON de Laravel (lang/en.json): si no hay
 * traducción, se muestra el texto en español. Los reemplazos usan la misma
 * sintaxis de Laravel: t('Hola, :name', { name }).
 */
export function translate(translations, key, replacements = {}) {
    let text = translations?.[key] ?? key;

    for (const [name, value] of Object.entries(replacements)) {
        text = text.replaceAll(`:${name}`, value ?? '');
    }

    return text;
}

export function useTranslations() {
    const page = usePage();

    return {
        t: (key, replacements) => translate(page.props.translations, key, replacements),
        locale: () => page.props.locale ?? 'es',
        // Locale para Intl (fechas y números).
        intl: () => (page.props.locale === 'en' ? 'en-US' : 'es-CO'),
    };
}

export const i18n = {
    install(app) {
        app.config.globalProperties.$t = function (key, replacements) {
            return translate(this.$page?.props?.translations, key, replacements);
        };
    },
};
