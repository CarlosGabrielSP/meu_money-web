<script setup lang="ts">
import { Info } from '@lucide/vue';
import { ref, watch } from 'vue';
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
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import type { EscopoSerie, TipoLancamento } from '@/types';

const aberto = defineModel<boolean>('open', { required: true });

const props = defineProps<{
    acao: 'editar' | 'excluir' | 'sair' | 'desagrupar';
    /** Names the executed installments "pagas" or "recebidas" (DEC-093). */
    tipo?: TipoLancamento;
    erro?: string;
    processando?: boolean;
}>();

const emit = defineEmits<{
    confirmar: [escopo: EscopoSerie];
}>();

const escopo = ref<EscopoSerie>('esta');

watch(aberto, (estaAberto) => {
    if (estaAberto) {
        escopo.value = 'esta';
    }
});

const titulos = {
    editar: 'Alterar quais parcelas?',
    excluir: 'Excluir quais parcelas?',
    sair: 'Sair da divisão em quais parcelas?',
    desagrupar: 'Desagrupar quais parcelas?',
};

/** What each option does, per action, around the installment the user opened (RN-462). */
const ajudas: Record<typeof props.acao, Record<EscopoSerie, string>> = {
    editar: {
        esta: 'Altera só a parcela atual.',
        proximas:
            'Altera a parcela atual, as seguintes e a série dali em diante.',
        todas: 'Altera as anteriores, a atual, as seguintes e a série dali em diante.',
    },
    excluir: {
        esta: 'Exclui só a parcela atual.',
        proximas:
            'Exclui a parcela atual e as seguintes; uma série recorrente termina nessa data.',
        todas: 'Exclui todas as parcelas da série; uma série recorrente termina.',
    },
    sair: {
        esta: 'Você sai da divisão só na parcela atual.',
        proximas:
            'Você sai na parcela atual, nas seguintes e nas que ainda serão geradas.',
        todas: 'Você sai em todas e nas que ainda serão geradas.',
    },
    desagrupar: {
        esta: 'Tira só a parcela atual do grupo.',
        proximas:
            'Tira do grupo a parcela atual e as seguintes; as futuras não entram mais no grupo.',
        todas: 'Tira do grupo todas as parcelas da série; as futuras não entram mais no grupo.',
    },
};

const opcoes: { valor: EscopoSerie; titulo: string }[] = [
    { valor: 'esta', titulo: 'Só esta parcela' },
    { valor: 'proximas', titulo: 'Esta e as próximas' },
    { valor: 'todas', titulo: 'Todas as parcelas' },
];
</script>

<template>
    <Dialog v-model:open="aberto">
        <DialogContent>
            <DialogHeader>
                <div
                    class="flex items-center justify-center gap-1.5 sm:justify-start"
                >
                    <DialogTitle>{{ titulos[props.acao] }}</DialogTitle>
                    <Popover>
                        <PopoverTrigger as-child>
                            <button
                                type="button"
                                class="inline-flex size-6 shrink-0 cursor-help items-center justify-center rounded-md text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                data-test="ajuda-escopo"
                            >
                                <Info class="size-4" aria-hidden="true" />
                                <span class="sr-only"
                                    >O que cada opção faz</span
                                >
                            </button>
                        </PopoverTrigger>
                        <PopoverContent
                            class="w-80 max-w-[calc(100vw-2rem)]"
                            align="start"
                        >
                            <dl class="grid gap-2 text-sm">
                                <div v-for="opcao in opcoes" :key="opcao.valor">
                                    <dt class="font-semibold">
                                        {{ opcao.titulo }}
                                    </dt>
                                    <dd class="text-muted-foreground">
                                        {{ ajudas[props.acao][opcao.valor] }}
                                    </dd>
                                </div>
                            </dl>
                        </PopoverContent>
                    </Popover>
                </div>
                <DialogDescription>
                    <template v-if="props.acao === 'desagrupar'">
                        Nas opções em massa, saem as parcelas do mesmo grupo e
                        as futuras deixam de entrar nele.
                    </template>
                    <template v-else>
                        Parcelas já
                        {{ props.tipo === 'receita' ? 'recebidas' : 'pagas' }}
                        não mudam nas opções em massa.
                    </template>
                </DialogDescription>
            </DialogHeader>
            <fieldset class="grid gap-2">
                <legend class="sr-only">Escopo</legend>
                <label
                    v-for="opcao in opcoes"
                    :key="opcao.valor"
                    class="flex items-center gap-2"
                >
                    <input v-model="escopo" type="radio" :value="opcao.valor" />
                    {{ opcao.titulo }}
                </label>
            </fieldset>
            <InputError :message="erro" />
            <DialogFooter>
                <Button
                    :variant="
                        props.acao === 'excluir' ? 'destructive' : 'default'
                    "
                    :disabled="processando"
                    @click="emit('confirmar', escopo)"
                >
                    {{
                        {
                            editar: 'Salvar',
                            excluir: 'Excluir',
                            sair: 'Sair',
                            desagrupar: 'Desagrupar',
                        }[props.acao]
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
