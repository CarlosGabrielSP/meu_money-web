<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { Pencil } from '@lucide/vue';
import type { Component } from 'vue';
import { ref, useId } from 'vue';
import LancamentoController from '@/actions/App/Http/Controllers/LancamentoController';
import { iconesCategoria } from '@/components/categorias/icones';
import IconeAtalho from '@/components/inicio/IconeAtalho.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { dataCompleta } from '@/lib/datas';
import { mascararValor } from '@/lib/dinheiro';
import { edit as editarAtalhos } from '@/routes/lancamentos-rapidos';
import type { AtalhoLancamento, TipoLancamento } from '@/types';

const props = defineProps<{
    atalhos: AtalhoLancamento[];
    carteiraId: number;
    carteiraNome: string;
    dataPadrao: string;
}>();

const aberto = ref(false);
const selecionado = ref<AtalhoLancamento | null>(null);
const idValor = useId();
const idDescricao = useId();
let botaoOrigem: HTMLButtonElement | null = null;

const form = useForm({
    valor: '',
    descricao: '',
});

/** Icon of the category, the generic tag when unknown. */
function iconeDe(icone: string): Component {
    return iconesCategoria[icone] ?? iconesCategoria.tag;
}

/** Square tinted by the type; a tap darkens it, since phones have no hover. */
function classesDoQuadrado(tipo: TipoLancamento): string {
    return tipo === 'receita'
        ? 'border-emerald-600/25 bg-emerald-600/8 hover:bg-emerald-600/12 active:bg-emerald-600/18 dark:border-emerald-400/25 dark:bg-emerald-400/10 dark:hover:bg-emerald-400/15 dark:active:bg-emerald-400/20'
        : 'border-red-600/25 bg-red-600/8 hover:bg-red-600/12 active:bg-red-600/18 dark:border-red-400/25 dark:bg-red-400/10 dark:hover:bg-red-400/15 dark:active:bg-red-400/20';
}

function abrir(atalho: AtalhoLancamento, evento: MouseEvent): void {
    botaoOrigem = evento.currentTarget as HTMLButtonElement;
    selecionado.value = atalho;
    // Inertia keeps the last saved values as the defaults, so each opening starts empty (P-057).
    form.defaults({ valor: '', descricao: atalho.nome });
    form.resetAndClearErrors();
    aberto.value = true;
}

/**
 * Each focus selects the whole description, so typing replaces the category name (RN-378 item 2).
 * The selection waits a frame: a tap or click would otherwise place the caret and undo it.
 */
function selecionarDescricao(evento: FocusEvent): void {
    const campo = evento.target as HTMLInputElement;

    requestAnimationFrame(() => campo.setSelectionRange(0, campo.value.length));
}

function devolverFoco(evento: Event): void {
    if (botaoOrigem?.isConnected) {
        evento.preventDefault();
        botaoOrigem.focus();
    }
}

function salvar(): void {
    const atalho = selecionado.value;

    if (atalho === null || form.processing) {
        return;
    }

    form.transform((campos) => ({
        ...campos,
        tipo: atalho.tipo,
        categoria_id: atalho.id,
        carteira_id: props.carteiraId,
        data: props.dataPadrao,
    })).submit(LancamentoController.store(), {
        preserveScroll: true,
        onSuccess: () => {
            aberto.value = false;
        },
    });
}
</script>

<template>
    <section
        v-if="atalhos.length"
        aria-labelledby="titulo-atalhos"
        data-tutorial="atalhos-lancamento"
    >
        <!-- Visible title, and a way to change the shortcuts right where they are. -->
        <div class="mb-1 flex items-center justify-between gap-2">
            <h2
                id="titulo-atalhos"
                class="text-sm font-medium text-muted-foreground"
            >
                Lançamentos rápidos
            </h2>
            <Link
                :href="editarAtalhos()"
                class="-mr-2 inline-flex min-h-11 items-center gap-1 rounded-md px-2 text-sm font-medium text-primary focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <Pencil class="size-3.5" aria-hidden="true" />
                Editar
            </Link>
        </div>

        <!-- Four rounded squares in one row, icon and name inside (RN-414 style); from the tablet
             width the icon goes left of the name, so the squares do not grow too tall. -->
        <ul class="grid grid-cols-4 gap-2">
            <li v-for="atalho in atalhos" :key="atalho.id" class="min-w-0">
                <button
                    type="button"
                    class="relative flex min-h-19 w-full min-w-0 flex-col items-center justify-center gap-1.5 rounded-2xl border px-1.5 py-3 text-center transition-[background-color,scale] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:scale-[0.97] motion-reduce:transition-none md:h-16 md:min-h-0 md:flex-row md:justify-start md:gap-3 md:px-4 md:py-0 md:text-left"
                    :class="classesDoQuadrado(atalho.tipo)"
                    :aria-label="`${atalho.nome} · ${atalho.tipo === 'receita' ? 'Receita' : 'Despesa'}`"
                    @click="abrir(atalho, $event)"
                >
                    <component
                        :is="iconeDe(atalho.icone)"
                        class="size-6 shrink-0"
                        :class="
                            atalho.tipo === 'receita'
                                ? 'text-emerald-700 dark:text-emerald-300'
                                : 'text-red-700 dark:text-red-300'
                        "
                        aria-hidden="true"
                    />
                    <span
                        class="line-clamp-2 min-w-0 text-xs leading-tight font-medium break-words md:text-sm"
                    >
                        {{ atalho.nome }}
                    </span>
                    <!-- The type never depends on color alone. -->
                    <span
                        aria-hidden="true"
                        class="absolute top-1.5 right-1.5 flex size-4 items-center justify-center rounded-full text-[11px] leading-none font-bold text-white"
                        :class="
                            atalho.tipo === 'receita'
                                ? 'bg-emerald-600'
                                : 'bg-red-600'
                        "
                        >{{ atalho.tipo === 'receita' ? '+' : '−' }}</span
                    >
                </button>
            </li>
        </ul>

        <Dialog v-model:open="aberto">
            <DialogContent
                v-if="selecionado"
                class="top-4 translate-y-0 sm:top-16 sm:max-w-sm"
                @close-auto-focus="devolverFoco"
            >
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-3 pr-6">
                        <IconeAtalho
                            :icone="selecionado.icone"
                            :tipo="selecionado.tipo"
                        />
                        {{ selecionado.nome }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            selecionado.tipo === 'receita'
                                ? 'Receita'
                                : 'Despesa'
                        }}
                        · {{ carteiraNome }} · {{ dataCompleta(dataPadrao) }}
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-4" @submit.prevent="salvar">
                    <div class="grid gap-2">
                        <Label :for="idValor">Valor em reais</Label>
                        <Input
                            :id="idValor"
                            :model-value="form.valor"
                            class="h-16 text-3xl font-semibold tabular-nums md:text-3xl"
                            inputmode="numeric"
                            placeholder="0,00"
                            required
                            @update:model-value="
                                form.valor = mascararValor(String($event))
                            "
                        />
                        <InputError :message="form.errors.valor" />
                    </div>

                    <div class="grid gap-2">
                        <Label :for="idDescricao">Descrição</Label>
                        <Input
                            :id="idDescricao"
                            v-model="form.descricao"
                            maxlength="255"
                            @focus="selecionarDescricao"
                            required
                        />
                        <InputError :message="form.errors.descricao" />
                    </div>

                    <template
                        v-for="(mensagem, campo) in form.errors"
                        :key="campo"
                    >
                        <InputError
                            v-if="campo !== 'valor' && campo !== 'descricao'"
                            :message="mensagem"
                        />
                    </template>

                    <!-- Main button first and "Cancelar" after it, as the other dialogs (RN-410). -->
                    <DialogFooter class="flex-row flex-wrap justify-end">
                        <Button type="submit" :disabled="form.processing">
                            <Spinner
                                v-if="form.processing"
                                aria-hidden="true"
                            />
                            Salvar lançamento
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            @click="aberto = false"
                        >
                            Cancelar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </section>
</template>
