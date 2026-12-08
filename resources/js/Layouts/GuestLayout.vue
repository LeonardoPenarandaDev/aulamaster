<script setup>
import CookieNotice from '@/Components/CookieNotice.vue';
import InstitutionLogo from '@/Components/InstitutionLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    // Caja ancha para textos largos (políticas).
    wide: { type: Boolean, default: false },
});
</script>

<template>
    <div
        class="relative flex min-h-screen flex-col items-center bg-gradient-to-b from-indigo-50 via-white to-white px-4 pb-24 pt-10 dark:from-indigo-950/40 dark:via-zinc-950 dark:to-zinc-950 sm:justify-center sm:pt-0"
    >
        <ThemeToggle class="absolute right-4 top-4" />
        <Link href="/" class="flex flex-col items-center gap-3 text-center sm:mt-10">
            <InstitutionLogo size="lg" />
            <span class="text-xl font-bold tracking-tight text-gray-800">{{ $page.props.institution.name }}</span>
        </Link>

        <div
            class="mt-8 w-full overflow-hidden rounded-2xl border border-gray-100 bg-white px-6 py-8 shadow-sm sm:px-8"
            :class="wide ? 'sm:max-w-3xl' : 'sm:max-w-md'"
        >
            <slot />
        </div>

        <nav
            v-if="$page.props.institution.policies?.privacy || $page.props.institution.policies?.cookies"
            class="mt-6 flex flex-wrap justify-center gap-4 text-xs text-gray-500"
        >
            <Link v-if="$page.props.institution.policies?.privacy" :href="route('policies.show', 'datos-personales')" class="hover:text-gray-800">
                Tratamiento de datos personales
            </Link>
            <Link v-if="$page.props.institution.policies?.cookies" :href="route('policies.show', 'cookies')" class="hover:text-gray-800">
                Política de cookies
            </Link>
        </nav>

        <CookieNotice />
    </div>
</template>
