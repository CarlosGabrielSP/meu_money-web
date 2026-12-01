<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { ChevronRight, EllipsisVertical, Layers } from '@lucide/vue';
import { useMediaQuery } from '@vueuse/core';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import CaixaExecutado from '@/components/lancamentos/CaixaExecutado.vue';
import LancamentoItem from '@/components/lancamentos/LancamentoItem.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useMarcaOtimista } from '@/composables/useMarcaOtimista';
import { formatarMoeda } from '@/lib/dinheiro';
import { destroy, executado, update } from '@/routes/grupos';
import type { GrupoLinha, ItemLancamento } from '@/types';

const props = defineProps<{
    grupo: GrupoLinha;
    selecionando: boolean;
    selecionados: Set<number>;
}>();

const emit = defineEmits<{
    editar: [item: ItemLancamento];
    selecionar: [item: ItemLancamento];
}>();

const expandido = ref(false);
const drawerAberto = ref(false);

/** Set when the drawer closes to hand over to the entry form or selection, which take the focus. */
let saindoParaOutraTela = false;

/**
 * Keeps the focus where the next screen put it when the drawer closed to edit or select;
 * a plain close (Esc, overlay) still returns the focus to the group row.
 */
function devolverFoco(evento: Event): void {
    if (saindoParaOutraTela) {
        evento.preventDefault();
        saindoParaOutraTela = false;
    }
}
const desktop = useMediaQuery('(min-width: 768px)');

/**
 * Outside selection mode the group opens in a drawer; in selection mode it still expands in
 * the list, so its items stay selectable (RN-363).
 */
function abrirGrupo(): void {
    if (props.selecionando) {
        expandido.value = !expandido.value;

        return;
    }

    drawerAberto.value = true;
}

/**
 * Closes the drawer before opening the entry form, so two sheets never stack.
 */
function editarDoDrawer(item: ItemLancamento): void {
    saindoParaOutraTela = true;
    drawerAberto.value = false;
    emit('editar', item);
}

/**
 * A long press in the drawer closes it and starts selection with the item marked, leaving the
 * group expanded in the list (RN-363 item 9).
 */
function selecionarDoDrawer(item: ItemLancamento): void {
    saindoParaOutraTela = true;
    drawerAberto.value = false;
    expandido.value = true;
    emit('selecionar', item);
}
const renomeando = ref(false);
const excluindo = ref(false);
const processando = ref(false);
const renomear = useForm({ nome: props.grupo.nome });

const opcoes = { preserveScroll: true, preserveState: true };

const status = useMarcaOtimista(
    () => props.grupo.status,
    'Não foi possível atualizar o grupo.',
);

/**
 * Marks or unmarks every visible share of the group in the month (RN-128), at once and without
 * reloading the page (RN-389).
 */
function executar(): void {
    const marcar = status.exibido.value !== 'executado';

    status.enviar(
        executado.url(props.grupo.id),
        {
            executado: marcar,
            cotas: props.grupo.itens.map((item) => item.cotaId),
        },
        marcar ? 'executado' : 'pendente',
    );
}

function abrirRenomear(): void {
    renomear.nome = props.grupo.nome;
    renomear.clearErrors();
    renomeando.value = true;
}

function confirmarRenomear(): void {
    renomear.patch(update.url(props.grupo.id), {
        ...opcoes,
        onSuccess: () => (renomeando.value = false),
    });
}

function excluir(): void {
    router.delete(destroy.url(props.grupo.id), {
        ...opcoes,
        onStart: () => (processando.value = true),
        onFinish: () => (processando.value = false),
        onSuccess: () => (excluindo.value = false),
    });
}
</script>

<template>
    <li>
        <div class="flex items-center gap-3 px-3 py-2">
            <!-- A group in a card has no status and keeps no room for the box (RN-211, RN-380). -->
            <span v-if="selecionando" class="size-6 shrink-0" />
            <CaixaExecutado
                v-else-if="grupo.status !== null"
                :tipo="grupo.tipo"
                :model-value="
                    status.exibido.value === 'parcial'
                        ? 'indeterminate'
                        : status.exibido.value === 'executado'
                "
                :rotulo="`Marcar grupo como ${grupo.tipo === 'receita' ? 'recebido' : 'pago'}: ${grupo.nome}`"
                data-tutorial="executado"
                @update:model-value="executar"
            />
            <button
                type="button"
                class="flex min-w-0 flex-1 items-center gap-2 text-left"
                :aria-expanded="selecionando ? expandido : undefined"
                :aria-haspopup="selecionando ? undefined : 'dialog'"
                @click="abrirGrupo"
            >
                <ChevronRight
                    class="size-4 shrink-0 transition-transform"
                    :class="{ 'rotate-90': selecionando && expandido }"
                />
                <span class="min-w-0 flex-1">
                    <span class="flex items-center gap-1.5">
                        <span class="truncate font-medium">{{
                            grupo.nome
                        }}</span>
                        <Layers
                            class="size-3.5 shrink-0 text-muted-foreground"
                            aria-label="Grupo"
                        />
                        <span class="text-xs text-muted-foreground">
                            {{ grupo.quantidade }}
                            {{ grupo.quantidade === 1 ? 'item' : 'itens' }}
                        </span>
                    </span>
                    <span
                        class="flex items-center gap-2 text-xs text-muted-foreground"
                    >
                        <template v-if="status.exibido.value !== null">{{
                            {
                                executado:
                                    grupo.tipo === 'receita'
                                        ? 'Recebido'
                                        : 'Pago',
                                parcial: 'Parcial',
                                pendente: 'Pendente',
                            }[status.exibido.value]
                        }}</template>
                        <Badge v-if="grupo.filtrado" variant="secondary"
                            >Filtrado</Badge
                        >
                    </span>
                </span>
                <span class="shrink-0 font-medium tabular-nums">
                    {{ formatarMoeda(grupo.valor) }}
                </span>
            </button>
            <DropdownMenu>
                <DropdownMenuTrigger :as-child="true">
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-8"
                        :aria-label="`Ações do grupo ${grupo.nome}`"
                    >
                        <EllipsisVertical />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem @select="abrirRenomear">
                        Renomear
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        variant="destructive"
                        @select="excluindo = true"
                    >
                        Excluir grupo
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <ul
            v-if="selecionando && expandido"
            class="divide-y border-t bg-muted/30 pl-4"
        >
            <LancamentoItem
                v-for="item in grupo.itens"
                :key="item.chave"
                :no-cartao="grupo.status === null"
                :item="item"
                :selecionando="selecionando"
                :selecionado="
                    item.cotaId !== null && selecionados.has(item.cotaId)
                "
                @editar="emit('editar', $event)"
                @selecionar="emit('selecionar', $event)"
            />
        </ul>

        <Sheet v-model:open="drawerAberto">
            <SheetContent
                @close-auto-focus="devolverFoco"
                :side="desktop ? 'right' : 'bottom'"
                class="max-h-[85vh] gap-0 rounded-t-3xl md:max-h-none md:rounded-none"
            >
                <SheetHeader>
                    <SheetTitle
                        class="flex items-center gap-2 font-display text-lg"
                    >
                        <Layers class="size-4 text-muted-foreground" />
                        {{ grupo.nome }}
                    </SheetTitle>
                    <SheetDescription class="flex items-center gap-2">
                        {{ grupo.quantidade }}
                        {{ grupo.quantidade === 1 ? 'item' : 'itens' }} ·
                        <span
                            class="font-medium text-foreground tabular-nums"
                            >{{ formatarMoeda(grupo.valor) }}</span
                        >
                        <Badge v-if="grupo.filtrado" variant="secondary"
                            >Filtrado</Badge
                        >
                    </SheetDescription>
                </SheetHeader>
                <ul class="divide-y overflow-y-auto border-t pb-6">
                    <LancamentoItem
                        v-for="item in grupo.itens"
                        :key="item.chave"
                        :no-cartao="grupo.status === null"
                        :item="item"
                        :selecionando="false"
                        :selecionado="false"
                        @editar="editarDoDrawer"
                        @selecionar="selecionarDoDrawer"
                    />
                </ul>
            </SheetContent>
        </Sheet>

        <Dialog v-model:open="renomeando">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Renomear grupo</DialogTitle>
                    <DialogDescription>
                        O nome muda em todos os meses.
                    </DialogDescription>
                </DialogHeader>
                <form class="grid gap-2" @submit.prevent="confirmarRenomear">
                    <Label :for="`nome-grupo-${grupo.id}`">Nome</Label>
                    <Input
                        :id="`nome-grupo-${grupo.id}`"
                        v-model="renomear.nome"
                        maxlength="100"
                        required
                    />
                    <InputError :message="renomear.errors.nome" />
                    <DialogFooter>
                        <Button type="submit" :disabled="renomear.processing">
                            Salvar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="excluindo">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Excluir grupo "{{ grupo.nome }}"?</DialogTitle>
                    <DialogDescription>
                        Só o agrupamento é desfeito, em todos os meses. Os
                        lançamentos continuam e os saldos não mudam.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        variant="destructive"
                        :disabled="processando"
                        @click="excluir"
                    >
                        Excluir grupo
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </li>
</template>
