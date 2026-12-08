<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import PortalCard from '@/Components/Portal/PortalCard.vue';
import PortalEmptyState from '@/Components/Portal/PortalEmptyState.vue';
import PortalStat from '@/Components/Portal/PortalStat.vue';
import SkillBadges from '@/Components/SkillBadges.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    level: String,
    topics: Array,
    history: Array,
});

const seenCount = computed(() => props.topics.filter((topic) => topic.times > 0).length);
const pendingCount = computed(() => props.topics.length - seenCount.value);
</script>

<template>
    <Head title="Mis temas" />

    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Mis temas</h2>
        </template>

        <div class="space-y-4">
            <PortalEmptyState
                v-if="!level"
                icon="book"
                title="No tienes un nivel en curso"
                text="Cuando estés matriculado verás aquí los temas de tu nivel y cuáles ya viste."
            />

            <template v-else>
                <div class="grid grid-cols-2 gap-4">
                    <PortalStat label="Temas vistos" :value="seenCount" />
                    <PortalStat label="Temas pendientes" :value="pendingCount" />
                </div>

                <PortalCard :title="`Temas de ${level}`" subtitle="Un tema cuenta como visto cuando asististe a la clase en la que se dio.">
                    <ul v-if="topics.length" class="divide-y divide-gray-100">
                        <li v-for="topic in topics" :key="topic.id" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <div>
                                <p class="font-medium text-gray-900">{{ topic.name }}</p>
                                <SkillBadges v-if="topic.skills?.length" :skills="topic.skills" class="mt-1" />
                            </div>
                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                :class="topic.times > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                            >
                                <template v-if="topic.times > 0">Visto {{ topic.times }} {{ topic.times === 1 ? 'vez' : 'veces' }} · último {{ topic.last_date }}</template>
                                <template v-else>Pendiente</template>
                            </span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-gray-500">Tu nivel todavía no tiene temas cargados.</p>
                </PortalCard>
            </template>

            <PortalCard v-if="history.length" title="Historial de temas vistos">
                <ul class="divide-y divide-gray-100">
                    <li v-for="topic in history" :key="topic.id" class="py-3 text-sm">
                        <p class="font-medium text-gray-900">{{ topic.name }} <span class="text-xs font-normal text-gray-400">· {{ topic.level }}</span></p>
                        <p class="text-gray-500">{{ topic.dates.join(', ') }}</p>
                    </li>
                </ul>
            </PortalCard>
        </div>
    </AppLayout>
</template>
