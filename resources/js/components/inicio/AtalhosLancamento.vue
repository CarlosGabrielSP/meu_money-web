<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { Pencil } from '@lucide/vue';
import { ref, useId, useTemplateRef } from 'vue';
import LancamentoController from '@/actions/App/Http/Controllers/LancamentoController';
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
import { useBordaDeRolagem } from '@/composables/useBordaDeRolagem';
import { dataCompleta } from '@/lib/datas';
import { mascararValor } from '@/lib/dinheiro';
import { edit as editarAtalhos } from '@/routes/lancamentos-rapidos';
import type { AtalhoLancamento } from '@/types';

const props = defineProps<{
    atalhos: AtalhoLancamento[];
    carteiraId: number;
    carteiraNome: string;
    dataPadrao: string;
}>();

const trilho = useTemplateRef<HTMLElement>('trilho');
const mascara = useBordaDeRolagem(trilho, () => props.atalhos);

const aberto = ref(false);
const selecionado = ref<AtalhoLancamento | null>(null);
const idTitulo = useId();
const idValor = useId();
const idDescricao = useId();
let botaoOrigem: HTMLButtonElement | null = null;

const form = useForm({
    valor: '',
    descricao: '',
});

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
        :aria-labelledby="idTitulo"
        data-tutorial="atalhos-lancamento"
    >
        <!-- Visible title, and a way to change the shortcuts right where they are. -->
        <div class="mb-1 flex items-center justify-between gap-2">
            <h2
                :id="idTitulo"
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

        <!-- Phone: one rail with 4 buttons in view and the others a swipe away, like the wallet
             chips; desktop: all in one row (RN-360). -->
        <ul
            ref="trilho"
            class="-mx-1 flex snap-x scroll-px-1 [scrollbar-width:none] gap-2 overflow-x-auto p-1 md:grid md:grid-cols-[repeat(var(--colunas),minmax(0,1fr))] md:overflow-visible"
            :style="[{ '--colunas': atalhos.length }, mascara]"
        >
            <li
                v-for="atalho in atalhos"
                :key="atalho.id"
                class="w-[calc((100%-1.5rem)/4)] min-w-0 shrink-0 snap-start md:w-auto"
            >
                <!-- Names wrap to two lines instead of hiding behind "…"; a tap darkens and
                     shrinks the icon a little, since phones have no hover; with reduced motion it
                     only darkens (RN-417, RN-418). -->
                <button
                    type="button"
                    class="group grid w-full min-w-0 content-start justify-items-center gap-1 rounded-lg px-0.5 py-1 text-center focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :title="`${atalho.nome} · ${atalho.tipo === 'receita' ? 'Receita' : 'Despesa'}`"
                    :aria-label="`${atalho.nome} · ${atalho.tipo === 'receita' ? 'Receita' : 'Despesa'}`"
                    @click="abrir(atalho, $event)"
                >
                    <IconeAtalho
                        :icone="atalho.icone"
                        :tipo="atalho.tipo"
                        class="size-14 group-hover:brightness-95 group-active:scale-95 group-active:brightness-90 motion-reduce:group-active:scale-100 dark:group-hover:brightness-110 dark:group-active:brightness-125 [&_svg]:size-6"
                    />
                    <span
                        class="line-clamp-2 w-full text-xs leading-tight font-medium break-words"
                    >
                        {{ atalho.nome }}
                    </span>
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
