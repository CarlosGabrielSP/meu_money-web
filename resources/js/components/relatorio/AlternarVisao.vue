<script setup lang="ts">
import type { VisaoRelatorio } from '@/types';

defineProps<{
    visao: VisaoRelatorio;
}>();

const emit = defineEmits<{
    mudar: [visao: VisaoRelatorio];
}>();

const opcoes: { valor: VisaoRelatorio; rotulo: string }[] = [
    { valor: 'mes', rotulo: 'Por mês' },
    { valor: 'acumulado', rotulo: 'Acumulado' },
];
</script>

<template>
    <!-- Month result or accumulated balance (RN-252), placed on the blocks it changes. -->
    <div
        role="group"
        aria-label="Mostrar valores"
        class="inline-flex shrink-0 rounded-lg border p-0.5"
    >
        <button
            v-for="opcao in opcoes"
            :key="opcao.valor"
            type="button"
            class="min-h-11 rounded-md px-3 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none simples:text-base"
            :class="
                visao === opcao.valor
                    ? 'bg-primary text-primary-foreground'
                    : 'text-muted-foreground hover:bg-accent'
            "
            :aria-pressed="visao === opcao.valor"
            @click="visao !== opcao.valor && emit('mudar', opcao.valor)"
        >
            {{ opcao.rotulo }}
        </button>
    </div>
</template>
