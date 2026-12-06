<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, X } from '@lucide/vue';
import { computed } from 'vue';
import CategoriaIcone from '@/components/categorias/CategoriaIcone.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { edit, update } from '@/routes/lancamentos-rapidos';
import type { TipoLancamento } from '@/types';

type CategoriaOpcao = {
    id: number;
    nome: string;
    tipo: 'receita' | 'despesa' | 'ambos';
    icone: string;
};

type AtalhoFixado = { categoriaId: number; tipo: TipoLancamento };

const props = defineProps<{
    categorias: CategoriaOpcao[];
    atalhos: AtalhoFixado[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Lançamentos rápidos',
                href: edit(),
            },
        ],
    },
});

/** Up to 4 pinned quick entries, the ones Início shows (RN-360). */
const LIMITE = 4;

const form = useForm({
    atalhos: props.atalhos.map((atalho) => ({
        categoria_id: atalho.categoriaId,
        tipo: atalho.tipo,
    })),
});

const porId = computed(
    () =>
        new Map(props.categorias.map((categoria) => [categoria.id, categoria])),
);

const cheio = computed(() => form.atalhos.length >= LIMITE);

/** Pins stored beyond the 4th (old limit of 8): they do not show on Início until removed. */
const excedentes = computed(() => Math.max(0, form.atalhos.length - LIMITE));

/** Categories not pinned yet, to add. */
const disponiveis = computed(() => {
    const fixadas = new Set(form.atalhos.map((atalho) => atalho.categoria_id));

    return props.categorias.filter((categoria) => !fixadas.has(categoria.id));
});

function adicionar(categoria: CategoriaOpcao, tipo: TipoLancamento): void {
    if (!cheio.value) {
        form.atalhos.push({ categoria_id: categoria.id, tipo });
    }
}

function remover(indice: number): void {
    form.atalhos.splice(indice, 1);
}

function mover(indice: number, deslocamento: -1 | 1): void {
    const destino = indice + deslocamento;
    const [atalho] = form.atalhos.splice(indice, 1);
    form.atalhos.splice(destino, 0, atalho);
}

function salvar(): void {
    form.put(update.url(), { preserveScroll: true });
}

/**
 * An empty list goes back to the 4 most used categories (RN-360). The screen list clears only
 * after the server saves, so a failed request keeps it.
 */
function voltarAoAutomatico(): void {
    form.transform(() => ({ atalhos: [] })).put(update.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.atalhos = [];
        },
        onFinish: () => {
            form.transform((dados) => dados);
        },
    });
}

/** The errors of the list and of its items, in one message under the list. */
const erros = computed(() =>
    Object.entries(form.errors)
        .filter(
            ([campo]) => campo === 'atalhos' || campo.startsWith('atalhos.'),
        )
        .map(([, mensagem]) => mensagem)
        .filter((mensagem, indice, todas) => todas.indexOf(mensagem) === indice)
        .join(' '),
);

function rotuloTipo(tipo: TipoLancamento): string {
    return tipo === 'receita' ? 'Receita' : 'Despesa';
}

function classeTipo(tipo: TipoLancamento): string {
    return tipo === 'receita'
        ? 'text-emerald-700 dark:text-emerald-400'
        : 'text-red-700 dark:text-red-400';
}
</script>

<template>
    <Head title="Lançamentos rápidos" />

    <h1 class="sr-only">Lançamentos rápidos</h1>

    <!-- Quick entries pinned by the user, in order, one type each (RN-360, DEC-120). -->
    <form class="space-y-6" @submit.prevent="salvar">
        <Heading
            variant="small"
            title="Fixadas"
            :description="`Até ${LIMITE} categorias, na ordem em que aparecem no Início. Sem nenhuma, o Início mostra as ${LIMITE} mais usadas; com menos de ${LIMITE}, completa com as mais usadas.`"
        />

        <p
            v-if="form.atalhos.length === 0"
            class="rounded-2xl border border-dashed p-4 text-sm text-muted-foreground"
        >
            Nenhuma categoria fixada. O Início mostra as {{ LIMITE }} mais
            usadas.
        </p>
        <p
            v-if="excedentes > 0"
            class="rounded-2xl border border-amber-500/40 bg-amber-500/10 p-4 text-sm"
            role="status"
        >
            Só as {{ LIMITE }} primeiras aparecem no Início. Remova
            {{ excedentes === 1 ? '1 categoria' : `${excedentes} categorias` }}
            para salvar.
        </p>
        <ol
            v-if="form.atalhos.length"
            class="divide-y rounded-2xl border bg-card"
        >
            <li
                v-for="(atalho, indice) in form.atalhos"
                :key="atalho.categoria_id"
                class="flex items-center gap-3 px-3 py-2"
                data-test="atalho-fixado"
            >
                <span
                    class="w-4 text-right text-sm text-muted-foreground tabular-nums"
                    >{{ indice + 1 }}</span
                >
                <CategoriaIcone
                    :icone="porId.get(atalho.categoria_id)?.icone ?? null"
                    class="size-8"
                />
                <span class="grid min-w-0 flex-1">
                    <span class="truncate font-medium">{{
                        porId.get(atalho.categoria_id)?.nome
                    }}</span>
                    <span class="text-xs" :class="classeTipo(atalho.tipo)">{{
                        rotuloTipo(atalho.tipo)
                    }}</span>
                    <span
                        v-if="indice >= LIMITE"
                        class="text-xs text-muted-foreground"
                        >Não aparece no Início</span
                    >
                </span>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    :disabled="indice === 0"
                    :aria-label="`Subir ${porId.get(atalho.categoria_id)?.nome}`"
                    @click="mover(indice, -1)"
                >
                    <ArrowUp />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    :disabled="indice === form.atalhos.length - 1"
                    :aria-label="`Descer ${porId.get(atalho.categoria_id)?.nome}`"
                    @click="mover(indice, 1)"
                >
                    <ArrowDown />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    :aria-label="`Remover ${porId.get(atalho.categoria_id)?.nome}`"
                    @click="remover(indice)"
                >
                    <X />
                </Button>
            </li>
        </ol>
        <InputError :message="erros" />

        <div class="flex flex-wrap gap-2">
            <Button type="submit" :disabled="form.processing || excedentes > 0"
                >Salvar</Button
            >
            <Button
                type="button"
                variant="outline"
                :disabled="form.processing"
                data-test="voltar-ao-automatico"
                @click="voltarAoAutomatico"
            >
                Voltar ao automático
            </Button>
        </div>

        <Heading
            variant="small"
            title="Categorias"
            :description="
                cheio
                    ? `Limite de ${LIMITE} atingido. Remova uma fixada para adicionar outra.`
                    : 'Toque para fixar. Categorias de receita e despesa pedem o tipo.'
            "
        />
        <ul class="divide-y rounded-2xl border bg-card">
            <li
                v-for="categoria in disponiveis"
                :key="categoria.id"
                class="flex items-center gap-3 px-3 py-2"
            >
                <CategoriaIcone :icone="categoria.icone" class="size-8" />
                <span class="min-w-0 flex-1 truncate">{{
                    categoria.nome
                }}</span>
                <template v-if="categoria.tipo === 'ambos'">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="cheio"
                        :aria-label="`Fixar ${categoria.nome} como receita`"
                        @click="adicionar(categoria, 'receita')"
                    >
                        Receita
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="cheio"
                        :aria-label="`Fixar ${categoria.nome} como despesa`"
                        @click="adicionar(categoria, 'despesa')"
                    >
                        Despesa
                    </Button>
                </template>
                <Button
                    v-else
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="cheio"
                    :aria-label="`Fixar ${categoria.nome}`"
                    @click="adicionar(categoria, categoria.tipo)"
                >
                    Fixar
                </Button>
            </li>
        </ul>
    </form>
</template>
