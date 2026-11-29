<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChartBarDecreasing, ChevronRight } from '@lucide/vue';
import { useMediaQuery } from '@vueuse/core';
import { computed, ref } from 'vue';
import CategoriaIcone from '@/components/categorias/CategoriaIcone.vue';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { mesPorExtenso } from '@/lib/datas';
import { formatarMoeda } from '@/lib/dinheiro';
import { relatorio } from '@/routes';
import type { GastoDoMes } from '@/types';

const props = defineProps<{
    gastos: GastoDoMes[];
    totalDespesas: number;
    carteiraId: number;
    mes: string;
    /** A card shows "Gastos da fatura" (RN-224, nota 07). */
    naFatura?: boolean;
    /** A delegated wallet has no "Ver relatório" (RN-279, CA-203.5). */
    semRelatorio?: boolean;
    /** The report counts from today, so the link shows only in the current month (RN-355). */
    mesAtual: boolean;
}>();

const aberto = ref(false);
const desktop = useMediaQuery('(min-width: 768px)');

const titulo = computed(() =>
    props.naFatura ? 'Gastos da fatura' : 'Gastos do mês',
);

const descricao = computed(() =>
    props.naFatura
        ? 'Compras da fatura por categoria.'
        : `Despesas de ${mesPorExtenso(props.mes)} por categoria.`,
);

function fracao(valor: number): number {
    return props.totalDespesas > 0 ? valor / props.totalDespesas : 0;
}
</script>

<template>
    <!-- A button like the bill notices that opens every expense category of the month, largest
         first, with a bar and the share of the month's expenses (RN-174, RN-355). Hidden when the
         month has none. "Ver relatório" opens this month of the wallet in the report. -->
    <div v-if="gastos.length > 0">
        <button
            type="button"
            class="flex w-full items-center gap-3 rounded-2xl border bg-card px-4 py-3 text-left hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            data-test="abrir-gastos"
            @click="aberto = true"
        >
            <ChartBarDecreasing
                class="size-5 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
            <span class="min-w-0 flex-1 font-medium">{{ titulo }}</span>
            <ChevronRight
                class="size-4 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
        </button>
        <Sheet v-model:open="aberto">
            <SheetContent
                :side="desktop ? 'right' : 'bottom'"
                class="max-h-[85vh] gap-0 rounded-t-3xl md:max-h-none md:rounded-none"
            >
                <SheetHeader>
                    <SheetTitle class="font-display text-lg">{{
                        titulo
                    }}</SheetTitle>
                    <SheetDescription>{{ descricao }}</SheetDescription>
                </SheetHeader>
                <div class="grid gap-4 overflow-y-auto px-4 pb-6">
                    <ul class="grid gap-4">
                        <li
                            v-for="gasto in gastos"
                            :key="gasto.nome"
                            class="flex items-center gap-3"
                        >
                            <CategoriaIcone
                                :icone="gasto.icone"
                                class="size-8"
                            />
                            <span class="grid min-w-0 flex-1 gap-1">
                                <span
                                    class="flex items-baseline justify-between gap-2"
                                >
                                    <span class="truncate text-sm">{{
                                        gasto.nome
                                    }}</span>
                                    <span
                                        class="text-sm font-medium tabular-nums"
                                        >{{ formatarMoeda(gasto.valor) }}</span
                                    >
                                </span>
                                <span class="flex items-center gap-2">
                                    <span
                                        class="h-1.5 flex-1 overflow-hidden rounded-full bg-muted"
                                    >
                                        <span
                                            class="block h-full rounded-full bg-primary"
                                            :style="{
                                                width: `${fracao(gasto.valor) * 100}%`,
                                            }"
                                        />
                                    </span>
                                    <span
                                        class="w-10 shrink-0 text-right text-xs text-muted-foreground tabular-nums"
                                        >{{
                                            Math.round(
                                                fracao(gasto.valor) * 100,
                                            )
                                        }}%</span
                                    >
                                </span>
                            </span>
                        </li>
                    </ul>
                    <Link
                        v-if="!semRelatorio && mesAtual"
                        :href="
                            relatorio({
                                query: {
                                    carteira: carteiraId,
                                    periodo: 'mes',
                                },
                            })
                        "
                        class="justify-self-end text-sm font-medium underline underline-offset-4 hover:text-muted-foreground"
                    >
                        Ver relatório
                    </Link>
                </div>
            </SheetContent>
        </Sheet>
    </div>
</template>
