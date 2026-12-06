<script setup lang="ts">
import { useResizeObserver, useScroll } from '@vueuse/core';
import { computed, useTemplateRef, watch } from 'vue';
import {
    classesChipClaro,
    classesFundoCarteira,
} from '@/components/carteiras/aparencia';
import CarteiraIcone from '@/components/carteiras/CarteiraIcone.vue';
import { formatarMoeda } from '@/lib/dinheiro';
import type { CarteiraDelegadaResumo, CarteiraResumo } from '@/types';

const props = defineProps<{
    carteiras: CarteiraResumo[];
    /** Wallets and cards delegated to the user, after the user's own (RN-383). */
    delegadas: CarteiraDelegadaResumo[];
    atual: number;
    saldos: Record<string, number>;
}>();

const chips = computed<(CarteiraResumo & { donoNome?: string })[]>(() => [
    ...props.carteiras,
    ...props.delegadas,
]);

const emit = defineEmits<{
    escolher: [id: number];
}>();

/**
 * The row fades at the edge that still has wallets beyond it, so a cut chip reads as "scroll for
 * more" and not as a broken layout.
 */
const linha = useTemplateRef<HTMLElement>('linha');
const { arrivedState, measure } = useScroll(linha);
// A rotation or a resized window changes what fits without any scroll event.
useResizeObserver(linha, () => measure());
// A wallet added, removed or renamed, or a new balance, changes the row content without changing
// the row size.
watch([chips, () => props.saldos], () => measure(), { flush: 'post' });
const mascara = computed(() => {
    const esquerda = arrivedState.left ? '#000' : 'transparent';
    const direita = arrivedState.right ? '#000' : 'transparent';
    const gradiente = `linear-gradient(to right, ${esquerda}, #000 2rem, #000 calc(100% - 2rem), ${direita})`;

    return { maskImage: gradiente, WebkitMaskImage: gradiente };
});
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
            </span>
        </button>
    </nav>
</template>
