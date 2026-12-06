<script setup lang="ts">
import { Info } from '@lucide/vue';
import { computed } from 'vue';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { formatarMoeda } from '@/lib/dinheiro';
import { tomDaLinha } from '@/lib/calculos';
import type { LinhaDoCalculo } from '@/lib/calculos';

const props = defineProps<{
    titulo: string;
    descricao: string;
    /** Signed parts of the value, in order; optional parts at zero are left out (RN-359). */
    linhas: LinhaDoCalculo[];
    total: number;
    /** Note under the total (RN-381). */
    nota?: string;
    /**
     * Secondary value: a dotted underline marks it as explainable instead of the info icon, so the
     * card keeps one icon per main value and less visual noise.
     */
    discreto?: boolean;
}>();

const visiveis = computed(() =>
    props.linhas.filter((linha) => !linha.opcional || linha.valor !== 0),
);

/** The first part shows its own sign; the others show the operation by the sign of the part. */
function operador(indice: number, valor: number): string {
    if (indice === 0) {
        return '';
    }

    // A subtracted zero is -0, so it keeps its minus sign.
    return valor < 0 || Object.is(valor, -0) ? '−' : '+';
}

/** Green for money in, red for money out or owed; darker shades on the light popover (RN-359). */
function classeDoTom(rotulo: string): string {
    const tom = tomDaLinha(rotulo);

    if (tom === 'entrada') {
        return 'text-emerald-600 dark:text-emerald-400';
    }

    return tom === 'saida' ? 'text-red-600 dark:text-red-400' : '';
}

function valorDaLinha(indice: number, valor: number): string {
    return formatarMoeda(indice === 0 ? valor : Math.abs(valor));
}
</script>

<template>
    <!-- A value of the card that opens its description and exact calculation (RN-359, DEC-119). -->
    <Popover>
        <PopoverTrigger as-child>
            <button
                type="button"
                class="inline-flex max-w-full cursor-help items-center gap-1 rounded-md text-left focus-visible:ring-2 focus-visible:ring-saldo-foreground/60 focus-visible:outline-none"
                :class="{
                    'underline decoration-current/50 decoration-dotted decoration-1 underline-offset-4 hover:decoration-current':
                        discreto,
                }"
                data-test="calculo-do-valor"
            >
                <slot />
                <span class="sr-only">, ver cálculo de {{ titulo }}</span>
                <Info
                    v-if="!discreto"
                    class="size-3.5 shrink-0 opacity-60"
                    aria-hidden="true"
                />
            </button>
        </PopoverTrigger>
        <PopoverContent class="w-80 max-w-[calc(100vw-2rem)]" align="start">
            <p class="font-semibold">{{ titulo }}</p>
            <p class="mt-1 text-sm text-muted-foreground">{{ descricao }}</p>
            <div
                v-if="visiveis.length > 0"
                class="mt-3 grid grid-cols-[auto_auto_minmax(0,1fr)] items-baseline gap-x-2 gap-y-1 text-sm"
            >
                <template v-for="(linha, indice) in visiveis" :key="indice">
                    <span
                        class="w-3 text-muted-foreground"
                        aria-hidden="true"
                        >{{ operador(indice, linha.valor) }}</span
                    >
                    <span
                        class="text-right tabular-nums"
                        :class="classeDoTom(linha.rotulo)"
                    >
                        <span class="sr-only">{{
                            operador(indice, linha.valor) === '−'
                                ? 'menos'
                                : operador(indice, linha.valor) === '+'
                                  ? 'mais'
                                  : ''
                        }}</span>
                        {{ valorDaLinha(indice, linha.valor) }}
                    </span>
                    <span class="min-w-0 text-muted-foreground">
                        {{ linha.rotulo }}
                    </span>
                </template>
                <span class="col-span-3 my-1 border-t" aria-hidden="true" />
                <span aria-hidden="true" />
                <span class="text-right font-semibold tabular-nums">
                    <span class="sr-only">igual a</span>
                    {{ formatarMoeda(total) }}
                </span>
                <span class="min-w-0 font-semibold">{{ titulo }}</span>
            </div>
            <p v-if="nota" class="mt-2 text-xs text-muted-foreground">
                {{ nota }}
            </p>
        </PopoverContent>
    </Popover>
</template>
