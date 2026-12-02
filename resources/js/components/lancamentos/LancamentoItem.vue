<script setup lang="ts">
import { Paperclip, Repeat, Users } from '@lucide/vue';
import { computed, onBeforeUnmount } from 'vue';
import CaixaExecutado from '@/components/lancamentos/CaixaExecutado.vue';
import TrofeuUltimaParcela from '@/components/lancamentos/TrofeuUltimaParcela.vue';
import { Badge } from '@/components/ui/badge';
import { useMarcaOtimista } from '@/composables/useMarcaOtimista';
import { diaEMes } from '@/lib/datas';
import { formatarMoeda } from '@/lib/dinheiro';
import { isUltimaParcela } from '@/lib/parcelas';
import { executado } from '@/routes/cotas';
import type { ItemLancamento } from '@/types';

const props = defineProps<{
    item: ItemLancamento;
    selecionando?: boolean;
    selecionado?: boolean;
    /** The list of a card or a mirror: no room for the box, also for an author without a share (RN-380). */
    noCartao?: boolean;
}>();

const emit = defineEmits<{
    editar: [item: ItemLancamento];
    selecionar: [item: ItemLancamento];
}>();

const selecionavel = computed(() => props.item.cotaId !== null);

/** Shares in a card have no box (RN-194); an invoice expanded in a wallet keeps the room for it. */
const temCaixa = computed(
    () => props.item.cotaId !== null && !props.item.cartao,
);

/**
 * A shared purchase in the author's card shows the purchase total and, below, the author's part
 * (RN-244, CA-183.4).
 */
const suaParteNoCartao = computed(
    () =>
        props.item.cartao &&
        props.item.compartilhado &&
        props.item.autor === null,
);
let temporizador: ReturnType<typeof setTimeout> | null = null;
let pressionouLongo = false;

/**
 * Press and hold on mobile starts the selection (screens and flows, "Agrupar").
 */
function iniciarPressao(evento: PointerEvent): void {
    pressionouLongo = false;

    if (evento.pointerType !== 'touch' || !selecionavel.value) {
        return;
    }

    temporizador = setTimeout(() => {
        pressionouLongo = true;
        emit('selecionar', props.item);
    }, 500);
}

function cancelarPressao(): void {
    if (temporizador !== null) {
        clearTimeout(temporizador);
        temporizador = null;
    }
}

onBeforeUnmount(cancelarPressao);

function clicar(): void {
    if (pressionouLongo) {
        pressionouLongo = false;

        return;
    }

    if (props.selecionando) {
        if (selecionavel.value) {
            emit('selecionar', props.item);
        }

        return;
    }

    emit('editar', props.item);
}

const status = useMarcaOtimista(
    () => props.item.executado,
    'Não foi possível atualizar o lançamento.',
);

/** Marks the share at once, without reloading the page (RN-389). */
function alternar(marcado: boolean): void {
    if (props.item.cotaId === null) {
        return;
    }

    status.enviar(
        executado.url(props.item.cotaId),
        { executado: marcado },
        marcado,
    );
}
</script>

<template>
    <li
        class="flex items-center gap-3 px-3 py-2.5"
        :class="{
            'bg-destructive/5': item.vencido && !selecionado,
            'bg-primary/10': selecionado,
        }"
    >
        <template v-if="selecionando">
            <span v-if="!selecionavel" class="size-6 shrink-0" />
            <CaixaExecutado
                v-else
                redondo
                :model-value="selecionado"
                :rotulo="`Selecionar: ${item.descricao}`"
                @update:model-value="emit('selecionar', item)"
            />
        </template>
        <!-- The list of a card keeps no room for the box (RN-380). -->
        <span v-else-if="!temCaixa && !noCartao" class="size-6 shrink-0" />
        <CaixaExecutado
            v-else-if="temCaixa"
            :model-value="status.exibido.value"
            :tipo="item.tipo"
            :rotulo="`${item.tipo === 'receita' ? 'Recebido' : 'Pago'}: ${item.descricao}`"
            data-tutorial="executado"
            @update:model-value="alternar($event === true)"
        />
        <button
            type="button"
            class="flex min-w-0 flex-1 items-center gap-3 text-left"
            :disabled="
                selecionando
                    ? !selecionavel
                    : item.edicao === null && item.participacao === null
            "
            @click="clicar"
            @pointerdown="iniciarPressao"
            @pointerup="cancelarPressao"
            @pointerleave="cancelarPressao"
            @pointercancel="cancelarPressao"
            @contextmenu="selecionavel && $event.preventDefault()"
        >
            <span class="min-w-0 flex-1">
                <span class="flex items-center gap-1.5">
                    <span class="truncate font-medium">{{
                        item.descricao
                    }}</span>
                    <span
                        v-if="item.parcela"
                        class="text-xs text-muted-foreground"
                    >
                        {{ item.parcela }}
                    </span>
                    <TrofeuUltimaParcela v-if="isUltimaParcela(item.parcela)" />
                    <Repeat
                        v-if="item.recorrente"
                        class="size-3.5 shrink-0 text-muted-foreground"
                        aria-label="Recorrente"
                    />
                    <Users
                        v-if="item.compartilhado"
                        class="size-3.5 shrink-0 text-muted-foreground"
                        aria-label="Compartilhado"
                    />
                    <Paperclip
                        v-if="item.temAnexo"
                        class="size-3.5 shrink-0 text-muted-foreground"
                        aria-label="Com anexo"
                    />
                    <span
                        v-if="item.registro?.lancadoPor"
                        class="inline-flex size-4 shrink-0 items-center justify-center rounded-full bg-muted text-[10px] font-semibold text-muted-foreground"
                        role="img"
                        :aria-label="`Lançado por ${item.registro.lancadoPor}`"
                        data-test="lancado-por"
                        >{{
                            item.registro.lancadoPor.charAt(0).toUpperCase()
                        }}</span
                    >
                </span>
                <span
                    class="flex items-center gap-2 text-xs text-muted-foreground"
                >
                    <span class="tabular-nums">{{ diaEMes(item.data) }}</span>
                    {{ item.categoria }}
                    <span v-if="item.autor">· de {{ item.autor }}</span>
                    <Badge v-if="item.vencido" variant="destructive"
                        >Vencido</Badge
                    >
                </span>
            </span>
            <span
                v-if="suaParteNoCartao"
                class="shrink-0 text-right tabular-nums"
            >
                <span class="block font-medium">{{
                    formatarMoeda(item.total)
                }}</span>
                <span class="block text-xs text-muted-foreground"
                    >sua parte {{ formatarMoeda(item.valor) }}</span
                >
            </span>
            <span v-else class="shrink-0 text-right tabular-nums">
                <span class="block font-medium">{{
                    formatarMoeda(item.valor)
                }}</span>
                <span
                    v-if="item.compartilhado"
                    class="block text-xs text-muted-foreground"
                    >de {{ formatarMoeda(item.total) }}</span
                >
            </span>
        </button>
    </li>
</template>
