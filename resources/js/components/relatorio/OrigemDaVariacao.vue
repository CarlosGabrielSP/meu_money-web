<script setup lang="ts">
import { computed } from 'vue';
import { formatarMoeda } from '@/lib/dinheiro';
import type { OrigemDaVariacao } from '@/types';

const props = defineProps<{
    origem: OrigemDaVariacao;
    /** "mês anterior" or "período anterior". */
    comparacao: string;
    /** "Este mês" or "Este período". */
    rotuloAtual: string;
    /** "N compras" on a card, "N despesas" in a common wallet (RN-451 item 3). */
    ehCartao: boolean;
}>();

type Linha = {
    id: string;
    rotulo: string;
    /** Name in the sentence, when the lowercase label does not read well (RN-451 item 1). */
    naFrase?: string;
    detalhe?: string;
    valor: number;
};

function vezes(quantidade: number): string {
    const nome = props.ehCartao ? 'compra' : 'despesa';

    return `${quantidade} ${quantidade === 1 ? nome : `${nome}s`}`;
}

/** The parts of the change, the largest first; parts of zero are left out. */
const linhas = computed<Linha[]>(() =>
    (
        [
            {
                id: 'novas',
                rotulo: 'Parcelas novas',
                detalhe: vezes(props.origem.novas.quantidade),
                valor: props.origem.novas.valor,
            },
            {
                id: 'terminaram',
                rotulo: 'Parcelas que terminaram',
                detalhe: vezes(props.origem.terminaram.quantidade),
                valor: props.origem.terminaram.valor,
            },
            {
                id: 'continuam',
                rotulo: 'Parcelas que continuam',
                valor: props.origem.continuam,
            },
            {
                id: 'recorrentes',
                rotulo: 'Recorrentes',
                valor: props.origem.recorrentes,
            },
            {
                id: 'avista',
                rotulo: 'À vista',
                naFrase: 'gastos à vista',
                valor: props.origem.avista,
            },
        ] satisfies Linha[]
    )
        .filter((linha) => linha.valor !== 0)
        .sort((a, b) => Math.abs(b.valor) - Math.abs(a.valor)),
);

const variacao = computed(() => props.origem.atual - props.origem.anterior);

/** One sentence with the largest part in the direction of the change. */
const frase = computed(() => {
    const principal = linhas.value.find((linha) =>
        variacao.value >= 0 ? linha.valor > 0 : linha.valor < 0,
    );

    if (variacao.value === 0 || principal === undefined) {
        return null;
    }

    return `${variacao.value > 0 ? 'A alta' : 'A queda'} veio principalmente de ${principal.naFrase ?? principal.rotulo.toLowerCase()} (${sinal(principal.valor)}).`;
});

function sinal(valor: number): string {
    return `${valor > 0 ? '+' : '−'}${formatarMoeda(Math.abs(valor))}`;
}
</script>

<template>
    <!-- Bridge from the previous period to this one: what ended, what started, what changed
         (RN-451). -->
    <div class="grid gap-3">
        <p v-if="frase" class="text-pretty">{{ frase }}</p>
        <dl class="grid gap-2 text-sm">
            <div
                class="flex items-baseline justify-between gap-3 text-muted-foreground"
            >
                <dt class="first-letter:uppercase">{{ comparacao }}</dt>
                <dd class="tabular-nums">
                    {{ formatarMoeda(origem.anterior) }}
                </dd>
            </div>
            <div
                v-for="linha in linhas"
                :key="linha.id"
                class="flex items-baseline justify-between gap-3"
            >
                <dt>
                    {{ linha.rotulo }}
                    <span
                        v-if="linha.detalhe"
                        class="text-xs text-muted-foreground"
                        >· {{ linha.detalhe }}</span
                    >
                </dt>
                <dd
                    class="font-medium tabular-nums"
                    :class="
                        linha.valor > 0
                            ? 'text-red-600 dark:text-red-400'
                            : 'text-emerald-700 dark:text-emerald-400'
                    "
                >
                    {{ sinal(linha.valor) }}
                </dd>
            </div>
            <div
                class="flex items-baseline justify-between gap-3 border-t pt-2 font-medium"
            >
                <dt>{{ rotuloAtual }}</dt>
                <dd class="tabular-nums">{{ formatarMoeda(origem.atual) }}</dd>
            </div>
        </dl>
    </div>
</template>
