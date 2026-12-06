<script setup lang="ts">
import { diaEMes } from '@/lib/datas';
import { formatarMoeda } from '@/lib/dinheiro';
import { formatarPercentual } from '@/lib/relatorio';
import type { MaioresLancamentos } from '@/types';

defineProps<{
    maiores: MaioresLancamentos;
    /** "despesas" or "compras". */
    rotuloDespesas: string;
}>();
</script>

<template>
    <!-- The largest expenses of the period and how much of the total they sum (draft, demo). -->
    <div class="grid gap-2">
        <p class="text-sm text-pretty text-muted-foreground">
            Somam {{ formatarMoeda(maiores.soma) }},
            {{ formatarPercentual(maiores.percentual) }} das
            {{ rotuloDespesas }} do período.
        </p>
        <ol class="divide-y">
            <li
                v-for="item in maiores.itens"
                :key="item.id"
                class="flex items-baseline justify-between gap-3 py-2"
            >
                <span class="grid min-w-0">
                    <span class="truncate">{{ item.descricao }}</span>
                    <span class="text-sm text-muted-foreground">
                        {{ diaEMes(item.data) }} · {{ item.categoria
                        }}<template v-if="item.parcela">
                            · parcela {{ item.parcela }}</template
                        >
                    </span>
                </span>
                <span class="shrink-0 font-medium tabular-nums">{{
                    formatarMoeda(item.valor)
                }}</span>
            </li>
        </ol>
    </div>
</template>
