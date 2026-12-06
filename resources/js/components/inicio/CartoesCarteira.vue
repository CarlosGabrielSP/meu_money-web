<script setup lang="ts">
import { computed, onMounted, ref, useTemplateRef, watch } from 'vue';
import {
    classesChipClaro,
    classesFundoCarteira,
} from '@/components/carteiras/aparencia';
import CarteiraIcone from '@/components/carteiras/CarteiraIcone.vue';
import { useBordaDeRolagem } from '@/composables/useBordaDeRolagem';
import { formatarMoeda } from '@/lib/dinheiro';
import type { CarteiraDelegadaResumo, CarteiraResumo } from '@/types';

const props = defineProps<{
    carteiras: CarteiraResumo[];
    /** Wallets and cards delegated to the user, after the user's own (RN-383). */
    delegadas: CarteiraDelegadaResumo[];
    atual: number;
    saldos: Record<string, number>;
    /** Final balance of each chip, in a smaller line (the report only, RN-445). */
    saldosFinais?: Record<string, number>;
}>();

/** One key for the browser, whatever the account (user's choice). */
const CHAVE_DA_SEGUNDA = 'meu-money:segunda-carteira';

const todas = computed<(CarteiraResumo & { donoNome?: string })[]>(() => [
    ...props.carteiras,
    ...props.delegadas,
]);

/** A chip other than the first one, which is the default wallet (the server sends it first). */
function eChipSemSerOPrimeiro(id: number): boolean {
    return todas.value.slice(1).some((carteira) => carteira.id === id);
}

/**
 * The last wallet shown that is not the default; it stays second while the default is shown, until
 * another one is chosen, and is kept in the browser across reloads (RN-427). Zero: none yet. The
 * stored one is read only after mount, so the first render matches the server's (SSR).
 */
const segunda = ref(eChipSemSerOPrimeiro(props.atual) ? props.atual : 0);

onMounted(() => {
    if (segunda.value === 0) {
        segunda.value = Number(localStorage.getItem(CHAVE_DA_SEGUNDA)) || 0;
    } else {
        localStorage.setItem(CHAVE_DA_SEGUNDA, String(segunda.value));
    }
});

/** Whether the keyboard focus was in the row when the shown wallet changed. */
let focoNaLinha = false;

watch(
    () => props.atual,
    (atual) => {
        focoNaLinha = linha.value?.contains(document.activeElement) ?? false;

        if (eChipSemSerOPrimeiro(atual)) {
            segunda.value = atual;
            localStorage.setItem(CHAVE_DA_SEGUNDA, String(atual));
        }
    },
);

/**
 * The default wallet stays first; the last wallet shown that is not the default leaves its place and
 * comes second, the others keep their order (RN-427).
 */
const chips = computed(() => {
    const lista = [...todas.value];
    const posicao = lista.findIndex(
        (carteira) => carteira.id === segunda.value,
    );

    if (posicao > 1) {
        lista.splice(1, 0, ...lista.splice(posicao, 1));
    }

    return lista;
});

const emit = defineEmits<{
    escolher: [id: number];
}>();

/** The row fades at the edge that still has wallets beyond it (RN-405). */
const linha = useTemplateRef<HTMLElement>('linha');
// A wallet added, removed or renamed, or a new balance, changes the row content without changing
// the row size.
const mascara = useBordaDeRolagem(linha, [chips, () => props.saldos]);

/**
 * The shown wallet is now second: bring the row back to its start so it is in view (RN-427). Moving
 * the chip in the DOM drops the keyboard focus, so it is given back.
 */
watch(
    () => props.atual,
    () => {
        linha.value?.scrollTo({
            left: 0,
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)')
                .matches
                ? 'auto'
                : 'smooth',
        });

        if (focoNaLinha) {
            linha.value
                ?.querySelector<HTMLElement>('[aria-current="true"]')
                ?.focus({ preventScroll: true });
        }
    },
    { flush: 'post' },
);
</script>

<template>
    <!-- One card per wallet with its current balance; tapping one shows that wallet (RN-171). The
         delegated ones come last, with their owner (RN-383). -->
    <nav
        ref="linha"
        aria-label="Carteiras"
        :style="mascara"
        class="flex snap-x scroll-px-1.5 [scrollbar-width:none] gap-3 overflow-x-auto p-1.5"
        data-tutorial="carteira"
    >
        <button
            v-for="carteira in chips"
            :key="carteira.id"
            type="button"
            class="flex min-w-40 shrink-0 snap-start items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-(--chip-texto) shadow-sm transition-shadow hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
            :class="
                carteira.id === atual
                    ? [
                          ...classesFundoCarteira(carteira.cor),
                          'ring-2 ring-foreground ring-offset-2 ring-offset-background',
                      ]
                    : classesChipClaro(carteira.cor)
            "
            :aria-current="carteira.id === atual ? 'true' : undefined"
            @click="carteira.id !== atual && emit('escolher', carteira.id)"
        >
            <CarteiraIcone
                :cor="carteira.cor"
                :icone="carteira.icone"
                :translucido="carteira.id === atual"
            />
            <span class="grid min-w-0">
                <span
                    class="truncate text-sm"
                    :class="{ 'font-medium': carteira.id === atual }"
                    >{{ carteira.nome }}</span
                >
                <span
                    v-if="carteira.donoNome"
                    class="truncate text-xs text-(--chip-texto-2)"
                    >de {{ carteira.donoNome }}</span
                >
                <!-- A card shows the to pay of the month invoice (RN-225). -->
                <span class="text-sm font-semibold tabular-nums"
                    ><span
                        v-if="carteira.tipo === 'cartao'"
                        class="font-normal text-(--chip-texto-2)"
                        >a pagar </span
                    >{{ formatarMoeda(saldos[carteira.id] ?? 0) }}</span
                >
                <span
                    v-if="
                        saldosFinais && saldosFinais[carteira.id] !== undefined
                    "
                    class="text-xs text-(--chip-texto-2) tabular-nums"
                    >{{ carteira.tipo === 'cartao' ? 'fim do mês' : 'final' }}
                    {{ formatarMoeda(saldosFinais[carteira.id]) }}</span
                >
            </span>
        </button>
    </nav>
</template>
