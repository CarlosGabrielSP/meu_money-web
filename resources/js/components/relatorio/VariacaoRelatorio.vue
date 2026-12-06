<script setup lang="ts">
import { ArrowDown, ArrowUp, Equal } from '@lucide/vue';
import { computed } from 'vue';
import { formatarPercentual } from '@/lib/relatorio';

const props = defineProps<{
    /** Change in percent against the previous period, or null when there is nothing to compare. */
    valor: number | null;
    /** "mês anterior" or "período anterior". */
    comparacao: string;
}>();

const icone = computed(() =>
    props.valor === null || props.valor === 0
        ? Equal
        : props.valor > 0
          ? ArrowUp
          : ArrowDown,
);

const palavra = computed(() =>
    props.valor === null || props.valor === 0
        ? 'Igual'
        : props.valor > 0
          ? 'Subiu'
          : 'Caiu',
);
</script>

<template>
    <!-- Change against the previous period: arrow and words, never the color alone (RN-180). -->
    <span class="inline-flex items-center gap-0.5 tabular-nums">
        <template v-if="valor === null">
            <span aria-hidden="true">—</span>
            <span class="sr-only">sem {{ comparacao }} para comparar</span>
        </template>
        <template v-else>
            <component
                :is="icone"
                class="size-3.5 shrink-0"
                aria-hidden="true"
            />
            <span class="sr-only">{{ palavra }}</span>
            {{ formatarPercentual(Math.abs(valor)) }}
            <span class="sr-only">em relação ao {{ comparacao }}</span>
        </template>
    </span>
</template>
