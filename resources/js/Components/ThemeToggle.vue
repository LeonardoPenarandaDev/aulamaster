<script setup>
import Icon from '@/Components/Icon.vue';
import { useTheme } from '@/theme';
import { computed } from 'vue';

/**
 * Cambia entre tema claro, oscuro y el del sistema.
 */
defineProps({
    buttonClass: { type: String, default: 'text-slate-500 hover:bg-slate-100 hover:text-slate-900' },
});

const { theme, setTheme } = useTheme();

const options = {
    light: { icon: 'sun', label: 'Tema claro', next: 'dark' },
    dark: { icon: 'moon', label: 'Tema oscuro', next: 'system' },
    system: { icon: 'monitor', label: 'Tema del sistema', next: 'light' },
};

const current = computed(() => options[theme.value] ?? options.system);
</script>

<template>
    <button
        type="button"
        class="rounded-full p-2 transition"
        :class="buttonClass"
        :title="$t(':theme (clic para cambiar)', { theme: $t(current.label) })"
        :aria-label="$t(current.label)"
        @click="setTheme(current.next)"
    >
        <Icon :name="current.icon" class="h-5 w-5" />
    </button>
</template>
