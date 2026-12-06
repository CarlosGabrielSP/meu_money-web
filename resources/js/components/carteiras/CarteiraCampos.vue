<script setup lang="ts">
import { computed, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue';
import CampoSelecao from '@/components/CampoSelecao.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    coresCarteira,
    fundoDoCard,
    iconesCarteira,
    nomesSkin,
} from './aparencia';
import type { ModoImagem } from './aparencia';

export type CompetenciaFatura = 'fechamento' | 'vencimento';

export type DadosCartao = {
    diaVencimento: number;
    diasFechamento: number;
    competencia: CompetenciaFatura;
    carteiraVinculadaId: number | null;
};

const props = withDefaults(
    defineProps<{
        cores: string[];
        icones: string[];
        /** Card skins (RN-398); keys of App\Enums\SkinCarteira. */
        skins: string[];
        errors: Record<string, string | undefined>;
        nome?: string;
        cor?: string;
        icone?: string;
        skin?: string;
        /** Address of the current card background image, and how it sits (RN-399). */
        imagem?: string | null;
        imagemModo?: ModoImagem;
        /** Type of a wallet being edited; null when creating (RN-190). */
        tipo?: 'comum' | 'cartao' | null;
        cartao?: DadosCartao | null;
        carteirasComuns?: { id: number; nome: string }[];
        simples?: boolean;
        /** Author of the card a mirror follows; null for any other wallet (RF-182). */
        autorDoEspelho?: string | null;
    }>(),
    {
        nome: '',
        cor: 'blue',
        icone: 'wallet',
        skin: 'simples',
        imagem: null,
        imagemModo: 'veu',
        tipo: null,
        cartao: null,
        carteirasComuns: () => [],
        simples: false,
        autorDoEspelho: null,
    },
);

const tipoEscolhido = ref<'comum' | 'cartao'>(props.tipo ?? 'comum');
const corEscolhida = ref(props.cor);
const skinEscolhida = ref(props.skin);

/**
 * Background image (RN-399): a new file is previewed from the browser; the server shrinks and
 * converts it on save. Removing sends `remover_imagem`, and the skin comes back on the card.
 */
const campoImagem = useTemplateRef<HTMLInputElement>('campoImagem');
const imagemNova = ref<string | null>(null);
const removerImagemAtual = ref(false);
const modoImagemEscolhido = ref<ModoImagem>(props.imagemModo);
const imagemNaPrevia = computed(
    () => imagemNova.value ?? (removerImagemAtual.value ? null : props.imagem),
);
const modosImagem = [
    { modo: 'veu', rotulo: 'Véu escuro' },
    { modo: 'cor', rotulo: 'Na cor da carteira' },
] as const;

/** Previews of the skins and of the two ways the image sits, in the chosen color (RN-398, RN-399). */
const previasSkin = computed(() =>
    props.skins.map((skin) => ({
        skin,
        classes: fundoDoCard({ cor: corEscolhida.value, skin }).classes,
    })),
);
const previasImagem = computed(() =>
    modosImagem.map((opcao) => ({
        ...opcao,
        fundo: fundoDoCard({
            cor: corEscolhida.value,
            imagem: imagemNaPrevia.value,
            modo: opcao.modo,
        }),
    })),
);

function liberarImagemNova(): void {
    if (imagemNova.value) {
        URL.revokeObjectURL(imagemNova.value);
        imagemNova.value = null;
    }
}

function escolherImagem(evento: Event): void {
    const arquivo = (evento.target as HTMLInputElement).files?.[0];

    liberarImagemNova();

    if (arquivo) {
        imagemNova.value = URL.createObjectURL(arquivo);
        removerImagemAtual.value = false;
    }
}

function removerImagem(): void {
    liberarImagemNova();

    if (campoImagem.value) {
        campoImagem.value.value = '';
    }

    removerImagemAtual.value = props.imagem !== null;
}

onBeforeUnmount(liberarImagemNova);
const iconeEscolhido = ref(props.icone);
const iconeMexido = ref(false);
const vinculadaId = ref<number | null>(
    props.cartao?.carteiraVinculadaId ?? props.carteirasComuns[0]?.id ?? null,
);
const ehCartao = computed(() => tipoEscolhido.value === 'cartao');
const dias = Array.from({ length: 31 }, (_, indice) => indice + 1);
const diaVencimento = ref<number | null>(props.cartao?.diaVencimento ?? 10);

/**
 * Choosing "Cartão de crédito" sets the card icon while the user did not pick another (nota 07).
 */
watch(tipoEscolhido, (tipo) => {
    if (!iconeMexido.value) {
        iconeEscolhido.value = tipo === 'cartao' ? 'credit-card' : props.icone;
    }
});
</script>

<template>
    <div class="grid gap-4">
        <fieldset v-if="tipo === null" class="grid gap-2">
            <legend class="mb-2 text-sm font-medium">Tipo</legend>
            <div class="flex flex-wrap gap-4">
                <label class="flex items-center gap-2">
                    <input
                        v-model="tipoEscolhido"
                        type="radio"
                        name="tipo"
                        value="comum"
                    />
                    Carteira
                </label>
                <label class="flex items-center gap-2">
                    <input
                        v-model="tipoEscolhido"
                        type="radio"
                        name="tipo"
                        value="cartao"
                    />
                    Cartão de crédito
                </label>
            </div>
            <InputError :message="errors.tipo" />
        </fieldset>
        <p v-else class="text-sm text-muted-foreground">
            Tipo: {{ tipo === 'cartao' ? 'Cartão de crédito' : 'Carteira' }}
        </p>

        <div class="grid gap-2">
            <Label for="nome">Nome</Label>
            <Input
                id="nome"
                name="nome"
                :default-value="nome"
                maxlength="20"
                required
            />
            <InputError :message="errors.nome" />
        </div>

        <fieldset v-if="!(simples && ehCartao)" class="grid gap-2">
            <legend class="mb-2 text-sm font-medium">Cor</legend>
            <div class="flex flex-wrap gap-2">
                <label
                    v-for="opcao in cores"
                    :key="opcao"
                    class="cursor-pointer"
                >
                    <input
                        type="radio"
                        v-model="corEscolhida"
                        name="cor"
                        :value="opcao"
                        class="peer sr-only"
                    />
                    <span
                        :class="[
                            'block size-8 rounded-full ring-offset-2 ring-offset-background peer-checked:ring-2 peer-checked:ring-foreground peer-focus-visible:ring-2',
                            coresCarteira[opcao],
                        ]"
                        :aria-label="opcao"
                    />
                </label>
            </div>
            <InputError :message="errors.cor" />
        </fieldset>

        <fieldset v-if="!(simples && ehCartao)" class="grid gap-2">
            <legend class="mb-2 text-sm font-medium">Ícone</legend>
            <div class="grid grid-cols-5 gap-2 sm:grid-cols-10">
                <label
                    v-for="opcao in icones"
                    :key="opcao"
                    class="cursor-pointer"
                >
                    <input
                        v-model="iconeEscolhido"
                        type="radio"
                        name="icone"
                        :value="opcao"
                        class="peer sr-only"
                        @change="iconeMexido = true"
                    />
                    <span
                        class="flex size-9 items-center justify-center rounded-md border peer-checked:border-foreground peer-checked:bg-accent peer-focus-visible:ring-2"
                        :aria-label="opcao"
                    >
                        <component :is="iconesCarteira[opcao]" class="size-5" />
                    </span>
                </label>
            </div>
            <InputError :message="errors.icone" />
        </fieldset>
        <input v-else type="hidden" name="icone" :value="iconeEscolhido" />

        <!-- A card in the simple mode shows neither the skin nor the image, like color and icon. -->
        <template v-if="!(simples && ehCartao)">
            <!-- Card skin over the wallet color, with a preview of each one (RN-398). -->
            <fieldset class="grid gap-2">
                <legend class="mb-2 text-sm font-medium">Fundo do card</legend>
                <div class="grid grid-cols-3 gap-2">
                    <label
                        v-for="previa in previasSkin"
                        :key="previa.skin"
                        class="cursor-pointer"
                    >
                        <input
                            v-model="skinEscolhida"
                            type="radio"
                            name="skin"
                            :value="previa.skin"
                            class="peer sr-only"
                        />
                        <span
                            class="flex h-16 items-end rounded-xl p-2 text-xs font-medium text-white ring-offset-2 ring-offset-background peer-checked:ring-2 peer-checked:ring-foreground peer-focus-visible:outline-2 peer-focus-visible:outline-offset-4 peer-focus-visible:outline-ring"
                            :class="previa.classes"
                        >
                            {{ nomesSkin[previa.skin] ?? previa.skin }}
                        </span>
                    </label>
                </div>
                <InputError :message="errors.skin" />
            </fieldset>

            <!-- Background image in place of the skin, previewed in both ways it can sit (RN-399). -->
            <fieldset class="grid gap-2">
                <legend class="mb-2 text-sm font-medium">
                    Imagem de fundo
                </legend>
                <input
                    ref="campoImagem"
                    type="file"
                    name="imagem"
                    accept="image/jpeg,image/png,image/webp"
                    class="sr-only"
                    tabindex="-1"
                    aria-hidden="true"
                    @change="escolherImagem"
                />
                <Button
                    type="button"
                    variant="outline"
                    class="justify-self-start"
                    @click="campoImagem?.click()"
                >
                    Escolher imagem
                </Button>
                <div v-if="imagemNaPrevia" class="grid gap-2 sm:grid-cols-2">
                    <label
                        v-for="opcao in previasImagem"
                        :key="opcao.modo"
                        class="grid cursor-pointer gap-1"
                    >
                        <input
                            v-model="modoImagemEscolhido"
                            type="radio"
                            name="imagem_modo"
                            :value="opcao.modo"
                            class="peer sr-only"
                        />
                        <span class="text-xs text-muted-foreground">{{
                            opcao.rotulo
                        }}</span>
                        <span
                            class="grid h-28 content-between rounded-xl p-3 text-white ring-offset-2 ring-offset-background peer-checked:ring-2 peer-checked:ring-foreground peer-focus-visible:outline-2 peer-focus-visible:outline-offset-4 peer-focus-visible:outline-ring"
                            :class="opcao.fundo.classes"
                            :style="opcao.fundo.estilo"
                        >
                            <span class="text-xs text-white/75"
                                >Saldo final</span
                            >
                            <span class="text-2xl font-semibold tabular-nums"
                                >R$ 1.250,00</span
                            >
                            <span class="text-xs text-red-200 tabular-nums"
                                >− R$ 120,00 a pagar</span
                            >
                        </span>
                    </label>
                </div>
                <input
                    v-if="!imagemNaPrevia"
                    type="hidden"
                    name="imagem_modo"
                    :value="modoImagemEscolhido"
                />
                <input
                    v-if="removerImagemAtual"
                    type="hidden"
                    name="remover_imagem"
                    value="1"
                />
                <Button
                    v-if="imagemNaPrevia"
                    type="button"
                    variant="outline"
                    class="justify-self-start"
                    @click="removerImagem"
                >
                    Remover imagem
                </Button>
                <p class="text-sm text-muted-foreground">
                    JPG, PNG ou WebP, até 5 MB. Com imagem, o fundo do card fica
                    guardado e volta ao remover a imagem.
                </p>
                <InputError :message="errors.imagem" />
                <InputError :message="errors.imagem_modo" />
            </fieldset>
        </template>

        <!-- A mirror shows the author's dates as text and is always paid by a common wallet (RF-182, nota 07). -->
        <div v-if="ehCartao && autorDoEspelho !== null" class="grid gap-1">
            <p class="text-sm">
                Vence dia {{ cartao?.diaVencimento }} · fecha
                {{ cartao?.diasFechamento }} dias antes
            </p>
            <p class="text-sm text-muted-foreground">
                Definidos pelo cartão de {{ autorDoEspelho }}.
            </p>
        </div>

        <template v-if="ehCartao && autorDoEspelho === null">
            <div class="grid gap-2">
                <Label for="dia_vencimento">Dia do vencimento</Label>
                <CampoSelecao
                    id="dia_vencimento"
                    v-model="diaVencimento"
                    :opcoes="
                        dias.map((dia) => ({ valor: dia, rotulo: String(dia) }))
                    "
                />
                <input
                    type="hidden"
                    name="dia_vencimento"
                    :value="diaVencimento ?? ''"
                />
                <InputError :message="errors.dia_vencimento" />
            </div>

            <div v-if="!simples" class="grid gap-2">
                <Label for="dias_fechamento">
                    Fecha quantos dias antes do vencimento
                </Label>
                <Input
                    id="dias_fechamento"
                    name="dias_fechamento"
                    type="number"
                    min="1"
                    max="25"
                    :default-value="cartao?.diasFechamento ?? 10"
                />
                <InputError :message="errors.dias_fechamento" />
            </div>

            <fieldset v-if="!simples" class="grid gap-2">
                <legend class="mb-2 text-sm font-medium">
                    Nome da fatura pelo mês
                </legend>
                <div class="flex flex-wrap gap-4">
                    <label class="flex items-center gap-2">
                        <input
                            type="radio"
                            name="competencia"
                            value="fechamento"
                            :checked="
                                (cartao?.competencia ?? 'fechamento') ===
                                'fechamento'
                            "
                        />
                        do fechamento
                    </label>
                    <label class="flex items-center gap-2">
                        <input
                            type="radio"
                            name="competencia"
                            value="vencimento"
                            :checked="cartao?.competencia === 'vencimento'"
                        />
                        do vencimento
                    </label>
                </div>
                <p class="text-sm text-muted-foreground">
                    Use o mesmo do seu banco. Fechamento 25/10 e vencimento
                    05/11: fatura de outubro ou de novembro.
                </p>
                <InputError :message="errors.competencia" />
            </fieldset>
        </template>

        <template v-if="ehCartao">
            <div class="grid gap-2">
                <Label for="carteira_vinculada"
                    >Carteira que paga a fatura</Label
                >
                <CampoSelecao
                    id="carteira_vinculada"
                    v-model="vinculadaId"
                    :opcoes="[
                        ...carteirasComuns.map((carteira) => ({
                            valor: carteira.id,
                            rotulo: carteira.nome,
                        })),
                        ...(autorDoEspelho === null
                            ? [
                                  {
                                      valor: null,
                                      rotulo: 'Nenhuma, cartão independente',
                                  },
                              ]
                            : []),
                    ]"
                />
                <input
                    type="hidden"
                    name="carteira_vinculada_id"
                    :value="vinculadaId ?? ''"
                />
                <p
                    v-if="autorDoEspelho === null"
                    class="text-sm text-muted-foreground"
                >
                    Sem carteira, o pagamento da fatura não mexe em nenhum
                    saldo.
                </p>
                <InputError :message="errors.carteira_vinculada_id" />
            </div>
        </template>
    </div>
</template>
