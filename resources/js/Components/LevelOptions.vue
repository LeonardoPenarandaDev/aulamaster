<script setup>
import { computed } from 'vue';

/**
 * Opciones de un <select> de niveles agrupadas por curso. Respeta el orden
 * en que llegan los niveles (el de la ruta: Elementary 1 → Elementary 2 → …).
 */
const props = defineProps({
    levels: { type: Array, required: true },
});

const groups = computed(() => {
    const byCourse = new Map();

    for (const level of props.levels) {
        const course = level.course?.name ?? 'Sin curso';

        if (!byCourse.has(course)) {
            byCourse.set(course, []);
        }

        byCourse.get(course).push(level);
    }

    return [...byCourse.entries()].map(([course, levels]) => ({ course, levels }));
});
</script>

<template>
    <optgroup v-for="group in groups" :key="group.course" :label="group.course">
        <option v-for="level in group.levels" :key="level.id" :value="level.id">{{ level.name }}</option>
    </optgroup>
</template>
