<script setup lang="ts">
import type { ModoImagem } from '@/components/carteiras/aparencia';
import CampoSelecao from '@/components/CampoSelecao.vue';
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { ChevronDown, Mail, Plus } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import CarteiraController from '@/actions/App/Http/Controllers/CarteiraController';
import CarteiraMembroController from '@/actions/App/Http/Controllers/CarteiraMembroController';
import CarteiraCampos from '@/components/carteiras/CarteiraCampos.vue';
import type { DadosCartao } from '@/components/carteiras/CarteiraCampos.vue';
import CarteiraIcone from '@/components/carteiras/CarteiraIcone.vue';
import SelosCarteira from '@/components/carteiras/SelosCarteira.vue';
import Heading from '@/components/Heading.vue';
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
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useModoSimples } from '@/composables/useModoSimples';
import { home } from '@/routes';
import { index, padrao } from '@/routes/carteiras';
import { index as contatosIndex } from '@/routes/contatos';

type Membro = {
    id: number;
    userId: number;
    nome: string;
    status: 'pendente' | 'aceito' | 'recusado';
};

type Delegada = {
    id: number;
    carteiraId: number;
    nome: string;
    tipo: 'comum' | 'cartao';
    cor: string;
    icone: string;
    donoId: number;
    dono: string;
};

type Carteira = {
    id: number;
    nome: string;
    tipo: 'comum' | 'cartao';
    padrao: boolean;
    cor: string;
    icone: string;
    skin: string;
    imagem: string | null;
    imagemModo: ModoImagem;
    temConteudo: boolean;
    temCotas: boolean;
    membros: Membro[];
    espelho: boolean;
    cartao:
        | (DadosCartao & {
              carteiraVinculadaNome: string | null;
              autorDoEspelho: string | null;
              contatosDosEspelhos: string[];
          })
        | null;
};

const props = defineProps<{
    carteiras: Carteira[];
    contatos: { id: number; nome: string }[];
    delegadas: { convites: Delegada[]; carteiras: Delegada[] };
    cores: string[];
    icones: string[];
    skins: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Carteiras', href: index() }],
    },
});

const criando = ref(false);
const editando = ref<Carteira | null>(null);
const excluindo = ref<Carteira | null>(null);

/**
 * "?editar=ID" opens the edit dialog of that wallet or card, as the "Editar cartão" link of the
 * invoice card does; the parameter then leaves the address, so a reload does not reopen it.
 */
onMounted(() => {
    const url = new URL(window.location.href);
    const id = Number(url.searchParams.get('editar'));

    editando.value =
        props.carteiras.find((carteira) => carteira.id === id) ?? null;

    if (url.searchParams.has('editar')) {
        url.searchParams.delete('editar');
        // Through Inertia, so the stored page URL loses the parameter too and a back/forward or
        // reload does not reopen the dialog.
        router.replace({
            url: `${url.pathname}${url.search}${url.hash}`,
            preserveState: true,
            preserveScroll: true,
        });
    }
});
const modoExclusao = ref<'mover' | 'excluir' | null>('mover');

const destinoId = ref<number | null>(null);
const modoSimples = useModoSimples();

/**
 * Action in flight (e.g. "padrao-3", "convite-7"): its button shows a spinner and every action
 * button waits, so a double tap never sends the same request twice.
 */
const emAndamento = ref<string | null>(null);

function acompanhar(
    chave: string,
    aoIniciar?: () => void,
): {
    preserveScroll: true;
    onStart: () => void;
    onFinish: () => void;
} {
    return {
        preserveScroll: true,
        onStart: () => {
            emAndamento.value = chave;
            aoIniciar?.();
        },
        onFinish: () => (emAndamento.value = null),
    };
}

const carteirasComuns = computed(() =>
    props.carteiras.filter((carteira) => carteira.tipo === 'comum'),
);

/**
 * A common wallet moves only to another common wallet; a card to any other except a mirror
 * (DEC-087, RN-262).
 */
function destinosDe(carteira: Carteira): Carteira[] {
    return props.carteiras.filter(
        (outra) =>
            outra.id !== carteira.id &&
            !outra.cartao?.autorDoEspelho &&
            (carteira.tipo === 'cartao' || outra.tipo === 'comum'),
    );
}

const destinosPossiveis = computed(() =>
    excluindo.value === null ? [] : destinosDe(excluindo.value),
);

function abrirExclusao(carteira: Carteira): void {
    const destinos = destinosDe(carteira);

    // An empty wallet has nothing to move; with entries and no destination, the user chooses.
    if (!carteira.temConteudo) {
        modoExclusao.value = 'excluir';
    } else {
        modoExclusao.value = destinos.length > 0 ? 'mover' : null;
    }

    excluindo.value = carteira;
    destinoId.value = destinos[0]?.id ?? null;
}

function resumoDoCartao(carteira: Carteira): string {
    const cartao = carteira.cartao;

    if (cartao === null) {
        return '';
    }

    return `Vence dia ${cartao.diaVencimento} · ${cartao.carteiraVinculadaNome === null ? 'independente' : `paga por ${cartao.carteiraVinculadaNome}`}`;
}

/**
 * "B", "B e C", "B, C e D".
 */
function juntarNomes(nomes: string[]): string {
    return nomes.length < 2
        ? (nomes[0] ?? '')
        : `${nomes.slice(0, -1).join(', ')} e ${nomes[nomes.length - 1]}`;
}

/**
 * The contact never deletes a mirror with parts (RN-237, nota 07).
 */
function espelhoComPartes(carteira: Carteira): boolean {
    return Boolean(carteira.cartao?.autorDoEspelho) && carteira.temCotas;
}

const gerenciandoId = ref<number | null>(null);
const erroDeNovoConvite = ref<string | null>(null);
const convidadoId = ref<number | null>(null);

/**
 * The wallet whose members dialog is open, kept fresh from the props after each action.
 */
const gerenciando = computed(
    () =>
        props.carteiras.find(
            (carteira) => carteira.id === gerenciandoId.value,
        ) ?? null,
);

/**
 * Contacts without any record in the wallet; a refused one uses "Convidar de novo" (DEC-098).
 */
const contatosParaConvidar = computed(() =>
    gerenciando.value === null
        ? []
        : props.contatos.filter(
              (contato) =>
                  !gerenciando.value!.membros.some(
                      (membro) => membro.userId === contato.id,
                  ),
          ),
);

function abrirMembros(carteira: Carteira): void {
    gerenciandoId.value = carteira.id;
    convidadoId.value = null;
    erroDeNovoConvite.value = null;
}

function membrosAceitos(carteira: Carteira): number {
    return carteira.membros.filter((membro) => membro.status === 'aceito')
        .length;
}

/**
 * "1 membro", "2 membros"; counts only accepted members (DEC-098).
 */
function rotuloDeMembros(carteira: Carteira): string {
    const total = membrosAceitos(carteira);

    return `${total} ${total === 1 ? 'membro' : 'membros'}`;
}

const situacaoDoMembro: Record<Membro['status'], string> = {
    aceito: 'Membro',
    pendente: 'Convite pendente',
    recusado: 'Recusou',
};

function convidarDeNovo(carteira: Carteira, membro: Membro): void {
    router.post(
        CarteiraMembroController.store(carteira.id).url,
        { user_id: membro.userId },
        {
            ...acompanhar(
                `membro-${membro.id}`,
                () => (erroDeNovoConvite.value = null),
            ),
            onError: (errors) =>
                (erroDeNovoConvite.value = errors.user_id ?? null),
        },
    );
}

function cancelarConvite(membro: Membro): void {
    router.delete(
        CarteiraMembroController.destroy(membro.id).url,
        acompanhar(`membro-${membro.id}`),
    );
}

function responderConvite(convite: Delegada, aceitar: boolean): void {
    const rota = aceitar
        ? CarteiraMembroController.aceitar(convite.id)
        : CarteiraMembroController.recusar(convite.id);

    router.post(
        rota.url,
        {},
        acompanhar(`convite-${convite.id}-${aceitar ? 'aceitar' : 'recusar'}`),
    );
}

/**
 * Removing a member or leaving asks for confirmation (nota 07).
 */
const confirmando = ref<{ id: number; titulo: string; texto: string } | null>(
    null,
);

function confirmarRemocao(carteira: Carteira, membro: Membro): void {
    confirmando.value = {
        id: membro.id,
        titulo: `Remover ${membro.nome}?`,
        texto: `${membro.nome} perde o acesso a ${carteira.nome}. Os lançamentos ficam.`,
    };
}

function confirmarSaida(delegada: Delegada): void {
    confirmando.value = {
        id: delegada.id,
        titulo: `Sair de ${delegada.nome}?`,
        texto: `Você perde o acesso a ${delegada.nome} de ${delegada.dono}.`,
    };
}

function confirmar(): void {
    if (confirmando.value === null) {
        return;
    }

    router.delete(CarteiraMembroController.destroy(confirmando.value.id).url, {
        ...acompanhar('confirmar'),
        onSuccess: () => (confirmando.value = null),
    });
}

/**
 * "Delegadas a mim" grouped by owner, already sorted by the server (DEC-098).
 */
const delegadasPorDono = computed(() => {
    const grupos = new Map<number, Delegada[]>();

    for (const delegada of props.delegadas.carteiras) {
        grupos.set(delegada.donoId, [
            ...(grupos.get(delegada.donoId) ?? []),
            delegada,
        ]);
    }

    return [...grupos.entries()].map(([donoId, carteiras]) => ({
        donoId,
        dono: carteiras[0].dono,
        carteiras,
    }));
});

function podeTornarPadrao(carteira: Carteira): boolean {
    return !carteira.padrao && carteira.tipo === 'comum';
}

function podeGerenciarMembros(carteira: Carteira): boolean {
    return !carteira.espelho && !modoSimples.value;
}

function tornarPadrao(carteira: Carteira): void {
    router.post(
        padrao(carteira.id).url,
        {},
        acompanhar(`padrao-${carteira.id}`),
    );
}
</script>

<template>
    <Head title="Carteiras" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                :nivel="1"
                title="Carteiras"
                description="Organize seus lançamentos por conta, cartão ou dinheiro"
            />
            <Button data-test="nova-carteira-button" @click="criando = true">
                <Plus /> Nova carteira
            </Button>
        </div>

        <!-- Pending invitations first: they wait for an answer, so they do not hide at the end of
             the page under "Delegadas a mim" (RF-202). -->
        <section
            v-if="delegadas.convites.length"
            aria-labelledby="titulo-convites"
            class="flex flex-col gap-3 rounded-2xl border border-primary/40 bg-primary/5 p-4"
        >
            <h2
                id="titulo-convites"
                class="flex items-center gap-2 text-sm font-semibold"
            >
                <Mail class="size-4" aria-hidden="true" />
                {{
                    delegadas.convites.length === 1
                        ? '1 convite para você'
                        : `${delegadas.convites.length} convites para você`
                }}
            </h2>
            <ul class="flex flex-col gap-3">
                <li
                    v-for="convite in delegadas.convites"
                    :key="convite.id"
                    class="flex flex-col gap-3 rounded-2xl border bg-card p-4"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <CarteiraIcone
                            :cor="convite.cor"
                            :icone="convite.icone"
                        />
                        <p class="min-w-0 flex-1 truncate font-medium">
                            {{ convite.nome }} · de {{ convite.dono }}
                        </p>
                        <SelosCarteira :tipo="convite.tipo" />
                    </div>
                    <div class="flex gap-2 sm:justify-end">
                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="emAndamento !== null"
                            @click="responderConvite(convite, false)"
                        >
                            <Spinner
                                aria-hidden="true"
                                v-if="
                                    emAndamento ===
                                    `convite-${convite.id}-recusar`
                                "
                            />
                            Recusar
                        </Button>
                        <Button
                            size="sm"
                            :disabled="emAndamento !== null"
                            @click="responderConvite(convite, true)"
                        >
                            <Spinner
                                aria-hidden="true"
                                v-if="
                                    emAndamento ===
                                    `convite-${convite.id}-aceitar`
                                "
                            />
                            Aceitar
                        </Button>
                    </div>
                </li>
            </ul>
        </section>

        <ul class="flex flex-col gap-3">
            <li
                v-for="carteira in carteiras"
                :key="carteira.id"
                class="flex flex-col gap-3 rounded-2xl border bg-card p-4"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <CarteiraIcone
                        :cor="carteira.cor"
                        :icone="carteira.icone"
                    />
                    <div class="min-w-0 flex-1">
                        <!-- The name opens Início on this wallet or card (RN-362). -->
                        <Link
                            :href="home({ query: { carteira: carteira.id } })"
                            class="block truncate font-medium underline-offset-4 hover:underline focus-visible:underline"
                            data-test="abrir-carteira"
                            >{{ carteira.nome }}</Link
                        >
                        <p
                            v-if="carteira.cartao"
                            class="truncate text-sm text-muted-foreground"
                        >
                            {{ resumoDoCartao(carteira) }}
                            <template v-if="membrosAceitos(carteira) > 0">
                                · {{ rotuloDeMembros(carteira) }}
                            </template>
                        </p>
                        <p
                            v-else-if="membrosAceitos(carteira) > 0"
                            class="truncate text-sm text-muted-foreground"
                        >
                            {{ rotuloDeMembros(carteira) }}
                        </p>
                    </div>
                    <!-- Badges in the top right corner (RN-396). -->
                    <SelosCarteira
                        :tipo="carteira.tipo"
                        :padrao="carteira.padrao"
                        :autor-do-espelho="carteira.cartao?.autorDoEspelho"
                    />
                </div>
                <!-- Desktop: every action side by side, "Abrir" first (RN-394). -->
                <div class="hidden flex-wrap justify-end gap-2 sm:flex">
                    <Button variant="outline" size="sm" as-child>
                        <Link
                            :href="home({ query: { carteira: carteira.id } })"
                            data-test="abrir-carteira-botao"
                            >Abrir</Link
                        >
                    </Button>
                    <Button
                        v-if="podeTornarPadrao(carteira)"
                        variant="outline"
                        size="sm"
                        :disabled="emAndamento !== null"
                        @click="tornarPadrao(carteira)"
                    >
                        <Spinner
                            aria-hidden="true"
                            v-if="emAndamento === `padrao-${carteira.id}`"
                        />
                        Tornar padrão
                    </Button>
                    <Button
                        v-if="podeGerenciarMembros(carteira)"
                        variant="outline"
                        size="sm"
                        @click="abrirMembros(carteira)"
                    >
                        Membros
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        @click="editando = carteira"
                    >
                        Editar
                    </Button>
                    <Button
                        v-if="!carteira.padrao"
                        variant="destructive"
                        size="sm"
                        :disabled="espelhoComPartes(carteira)"
                        @click="abrirExclusao(carteira)"
                    >
                        Excluir
                    </Button>
                </div>
                <!-- Phone: "Abrir" and the other actions under "Opções" (RN-394). -->
                <div class="flex gap-2 sm:hidden">
                    <Button variant="outline" size="sm" as-child>
                        <Link
                            :href="home({ query: { carteira: carteira.id } })"
                            data-test="abrir-carteira-botao-celular"
                            >Abrir</Link
                        >
                    </Button>
                    <DropdownMenu>
                        <DropdownMenuTrigger :as-child="true">
                            <Button
                                variant="outline"
                                size="sm"
                                data-test="opcoes-carteira"
                            >
                                Opções
                                <ChevronDown />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start">
                            <DropdownMenuItem
                                v-if="podeTornarPadrao(carteira)"
                                :disabled="emAndamento !== null"
                                @select="tornarPadrao(carteira)"
                            >
                                Tornar padrão
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                v-if="podeGerenciarMembros(carteira)"
                                @select="abrirMembros(carteira)"
                            >
                                Membros
                            </DropdownMenuItem>
                            <DropdownMenuItem @select="editando = carteira">
                                Editar
                            </DropdownMenuItem>
                            <template v-if="!carteira.padrao">
                                <DropdownMenuSeparator />
                                <DropdownMenuItem
                                    variant="destructive"
                                    :disabled="espelhoComPartes(carteira)"
                                    @select="abrirExclusao(carteira)"
                                >
                                    Excluir
                                </DropdownMenuItem>
                            </template>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
                <p
                    v-if="espelhoComPartes(carteira)"
                    class="text-sm text-muted-foreground"
                >
                    Este cartão tem compras divididas com
                    {{ carteira.cartao?.autorDoEspelho }}.
                </p>
            </li>
        </ul>

        <!-- Wallets delegated to the user (RF-201, RN-279); the invitations are at the top. -->
        <section v-if="delegadas.carteiras.length" class="flex flex-col gap-3">
            <h2
                class="text-sm font-semibold tracking-wide text-muted-foreground uppercase"
            >
                Delegadas a mim
            </h2>
            <div
                v-for="grupo in delegadasPorDono"
                :key="grupo.donoId"
                class="flex flex-col gap-2"
            >
                <h3 class="text-sm font-medium">{{ grupo.dono }}</h3>
                <ul class="flex flex-col gap-3">
                    <li
                        v-for="delegada in grupo.carteiras"
                        :key="delegada.id"
                        class="flex flex-col gap-3 rounded-2xl border bg-card p-4"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <CarteiraIcone
                                :cor="delegada.cor"
                                :icone="delegada.icone"
                            />
                            <Link
                                :href="
                                    home({
                                        query: {
                                            carteira: delegada.carteiraId,
                                        },
                                    })
                                "
                                class="min-w-0 flex-1 truncate font-medium underline-offset-4 hover:underline focus-visible:underline"
                                >{{ delegada.nome }}</Link
                            >
                            <SelosCarteira :tipo="delegada.tipo" />
                        </div>
                        <div class="flex gap-2 sm:justify-end">
                            <Button variant="outline" size="sm" as-child>
                                <Link
                                    :href="
                                        home({
                                            query: {
                                                carteira: delegada.carteiraId,
                                            },
                                        })
                                    "
                                    >Abrir</Link
                                >
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                @click="confirmarSaida(delegada)"
                            >
                                Sair
                            </Button>
                        </div>
                    </li>
                </ul>
            </div>
        </section>
    </div>

    <!-- Members of an owner's wallet or own card (RF-200, RF-202, RF-211, nota 07). -->
    <Dialog
        :open="gerenciando !== null"
        @update:open="gerenciandoId = $event ? gerenciandoId : null"
    >
        <DialogContent v-if="gerenciando">
            <DialogHeader>
                <DialogTitle>Membros de {{ gerenciando.nome }}</DialogTitle>
                <DialogDescription v-if="gerenciando.tipo === 'cartao'">
                    Membros lançam, editam, excluem e pagam a fatura deste
                    cartão em seu nome. A fatura continua só sua.
                </DialogDescription>
                <DialogDescription v-else>
                    Membros lançam, editam e excluem nesta carteira em seu nome.
                    O saldo continua só seu.
                </DialogDescription>
            </DialogHeader>

            <ul
                v-if="gerenciando.membros.length"
                class="divide-y rounded-xl border"
            >
                <li
                    v-for="membro in gerenciando.membros"
                    :key="membro.id"
                    class="flex items-center justify-between gap-3 p-3"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ membro.nome }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ situacaoDoMembro[membro.status] }}
                        </p>
                    </div>
                    <Button
                        v-if="membro.status === 'aceito'"
                        variant="outline"
                        size="sm"
                        :disabled="emAndamento !== null"
                        @click="confirmarRemocao(gerenciando, membro)"
                    >
                        Remover
                    </Button>
                    <Button
                        v-else-if="membro.status === 'pendente'"
                        variant="outline"
                        size="sm"
                        :disabled="emAndamento !== null"
                        @click="cancelarConvite(membro)"
                    >
                        <Spinner
                            aria-hidden="true"
                            v-if="emAndamento === `membro-${membro.id}`"
                        />
                        Cancelar
                    </Button>
                    <Button
                        v-else
                        variant="outline"
                        size="sm"
                        :disabled="emAndamento !== null"
                        @click="convidarDeNovo(gerenciando, membro)"
                    >
                        <Spinner
                            aria-hidden="true"
                            v-if="emAndamento === `membro-${membro.id}`"
                        />
                        Convidar de novo
                    </Button>
                </li>
            </ul>

            <p
                v-else
                class="rounded-xl border border-dashed p-4 text-center text-sm text-muted-foreground"
            >
                Ninguém foi convidado ainda.
            </p>

            <!-- "Convidar de novo" posts outside the form; its error (e.g. a deactivated contact) shows here. -->
            <InputError :message="erroDeNovoConvite ?? undefined" />
            <p v-if="!contatos.length" class="text-sm text-muted-foreground">
                Adicione um contato antes de convidar.
                <Link :href="contatosIndex()" class="underline">Contatos</Link>
            </p>
            <Form
                v-else-if="contatosParaConvidar.length"
                v-bind="CarteiraMembroController.store.form(gerenciando.id)"
                class="grid gap-2"
                :options="{ preserveScroll: true }"
                @start="emAndamento = 'convidar'"
                @finish="emAndamento = null"
                @success="convidadoId = null"
                v-slot="{ errors, processing }"
            >
                <Label for="user_id">Convidar</Label>
                <div class="flex gap-2">
                    <CampoSelecao
                        id="user_id"
                        v-model="convidadoId"
                        name="user_id"
                        class="flex-1"
                        placeholder="Escolha um contato"
                        :opcoes="
                            contatosParaConvidar.map((contato) => ({
                                valor: contato.id,
                                rotulo: contato.nome,
                            }))
                        "
                    />
                    <Button
                        :disabled="
                            processing ||
                            convidadoId === null ||
                            emAndamento !== null
                        "
                    >
                        Convidar
                    </Button>
                </div>
                <InputError :message="errors.user_id ?? errors.carteira" />
            </Form>
        </DialogContent>
    </Dialog>

    <Dialog
        :open="confirmando !== null"
        @update:open="confirmando = $event ? confirmando : null"
    >
        <DialogContent v-if="confirmando">
            <DialogHeader>
                <DialogTitle>{{ confirmando.titulo }}</DialogTitle>
                <DialogDescription>{{ confirmando.texto }}</DialogDescription>
            </DialogHeader>
            <!-- Red button first and "Voltar" after it, as the other dialogs (RN-410 item 3). -->
            <DialogFooter class="flex-row flex-wrap justify-end">
                <Button
                    variant="destructive"
                    :disabled="emAndamento !== null"
                    @click="confirmar"
                >
                    <Spinner
                        aria-hidden="true"
                        v-if="emAndamento === 'confirmar'"
                    />
                    {{
                        confirmando.titulo.startsWith('Sair')
                            ? 'Sair'
                            : 'Remover'
                    }}
                </Button>
                <Button variant="outline" @click="confirmando = null">
                    Voltar
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Dialog :open="criando" @update:open="criando = $event">
        <DialogContent
            class="max-h-[calc(100dvh-2rem)] overflow-y-auto overscroll-contain"
        >
            <Form
                v-bind="CarteiraController.store.form()"
                class="space-y-6"
                @success="criando = false"
                v-slot="{ errors, processing }"
            >
                <DialogHeader>
                    <DialogTitle>Nova carteira</DialogTitle>
                </DialogHeader>
                <CarteiraCampos
                    :cores="cores"
                    :icones="icones"
                    :skins="skins"
                    :errors="errors"
                    :carteiras-comuns="carteirasComuns"
                    :simples="modoSimples"
                />
                <!-- Main button first and "Cancelar" after it, also on phones (RN-410). -->
                <DialogFooter class="flex-row flex-wrap justify-end">
                    <Button :disabled="processing">
                        <Spinner aria-hidden="true" v-if="processing" /> Criar
                        carteira
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        @click="criando = false"
                    >
                        Cancelar
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>

    <Dialog
        :open="editando !== null"
        @update:open="editando = $event ? editando : null"
    >
        <DialogContent
            v-if="editando"
            class="max-h-[calc(100dvh-2rem)] overflow-y-auto overscroll-contain"
        >
            <Form
                v-bind="CarteiraController.update.form(editando.id)"
                class="space-y-6"
                @success="editando = null"
                v-slot="{ errors, processing }"
            >
                <DialogHeader>
                    <DialogTitle>Editar carteira</DialogTitle>
                </DialogHeader>
                <CarteiraCampos
                    :cores="cores"
                    :icones="icones"
                    :errors="errors"
                    :nome="editando.nome"
                    :cor="editando.cor"
                    :icone="editando.icone"
                    :skins="skins"
                    :skin="editando.skin"
                    :imagem="editando.imagem"
                    :imagem-modo="editando.imagemModo"
                    :tipo="editando.tipo"
                    :cartao="editando.cartao"
                    :carteiras-comuns="carteirasComuns"
                    :simples="modoSimples"
                    :autor-do-espelho="editando.cartao?.autorDoEspelho ?? null"
                />
                <!-- Main button first and "Cancelar" after it, also on phones (RN-410). -->
                <DialogFooter class="flex-row flex-wrap justify-end">
                    <Button :disabled="processing">
                        <Spinner aria-hidden="true" v-if="processing" /> Salvar
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        @click="editando = null"
                    >
                        Cancelar
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>

    <Dialog
        :open="excluindo !== null"
        @update:open="excluindo = $event ? excluindo : null"
    >
        <DialogContent v-if="excluindo">
            <Form
                v-bind="CarteiraController.destroy.form(excluindo.id)"
                class="space-y-6"
                @success="excluindo = null"
                v-slot="{ errors, processing }"
            >
                <DialogHeader>
                    <DialogTitle>Excluir {{ excluindo.nome }}?</DialogTitle>
                    <DialogDescription v-if="!excluindo.temConteudo">
                        A carteira está vazia.
                    </DialogDescription>
                    <DialogDescription v-else>
                        A carteira tem lançamentos. Escolha o que fazer com
                        eles.
                        <template v-if="excluindo.tipo === 'cartao'">
                            As compras de faturas fechadas também vão junto.
                        </template>
                        <!-- The contacts' parts follow the purchases (RF-190, nota 07, DEC-092). -->
                        <template
                            v-if="excluindo.cartao?.contatosDosEspelhos.length"
                        >
                            As partes de
                            {{
                                juntarNomes(
                                    excluindo.cartao.contatosDosEspelhos,
                                )
                            }}
                            vão junto: para o cartão de destino, para a carteira
                            de destino como rateio comum, ou são excluídas com
                            os pagamentos deles.
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <!-- An empty wallet has no choice to show: its mode goes hidden. -->
                <input
                    v-if="!excluindo.temConteudo"
                    type="hidden"
                    name="modo"
                    value="excluir"
                />

                <!-- Each choice is a whole tappable row. Without a wallet able to receive the
                     entries, "Mover" is off and nothing starts selected: deleting the entries is
                     never chosen for the user. -->
                <fieldset v-if="excluindo.temConteudo" class="grid gap-2">
                    <legend class="sr-only">
                        O que fazer com os lançamentos
                    </legend>
                    <label
                        class="flex cursor-pointer gap-3 rounded-xl border p-3 has-checked:border-primary has-checked:bg-primary/5 has-focus-visible:ring-2 has-focus-visible:ring-ring has-disabled:cursor-not-allowed has-disabled:opacity-60"
                    >
                        <input
                            v-model="modoExclusao"
                            type="radio"
                            name="modo"
                            value="mover"
                            class="mt-1 accent-primary"
                            :disabled="destinosPossiveis.length === 0"
                        />
                        <span class="grid gap-0.5">
                            <span class="font-medium">
                                Mover os lançamentos para outra carteira
                            </span>
                            <span class="text-sm text-muted-foreground">
                                {{
                                    destinosPossiveis.length === 0
                                        ? 'Nenhuma carteira pode receber estes lançamentos.'
                                        : 'Nada se perde; os lançamentos passam para a carteira escolhida.'
                                }}
                            </span>
                        </span>
                    </label>
                    <div
                        v-if="modoExclusao === 'mover'"
                        class="grid gap-2 pl-9"
                    >
                        <Label for="destino_id">Carteira de destino</Label>
                        <CampoSelecao
                            id="destino_id"
                            v-model="destinoId"
                            name="destino_id"
                            :opcoes="
                                destinosPossiveis.map((destino) => ({
                                    valor: destino.id,
                                    rotulo: destino.nome,
                                }))
                            "
                        />
                        <InputError :message="errors.destino_id" />
                    </div>
                    <label
                        class="flex cursor-pointer gap-3 rounded-xl border p-3 has-checked:border-destructive has-checked:bg-destructive/5 has-focus-visible:ring-2 has-focus-visible:ring-ring"
                    >
                        <input
                            v-model="modoExclusao"
                            type="radio"
                            name="modo"
                            value="excluir"
                            class="mt-1 accent-destructive"
                        />
                        <span class="grid gap-0.5">
                            <span class="font-medium">
                                Excluir os lançamentos junto
                            </span>
                            <span class="text-sm text-muted-foreground">
                                Não dá para desfazer.
                            </span>
                        </span>
                    </label>
                </fieldset>
                <InputError :message="errors.modo" />
                <InputError :message="errors.carteira" />

                <!-- Main button first and "Cancelar" after it, also on phones (RN-410). -->
                <DialogFooter class="flex-row flex-wrap justify-end">
                    <Button
                        variant="destructive"
                        :disabled="
                            processing ||
                            modoExclusao === null ||
                            (modoExclusao === 'mover' && destinoId === null)
                        "
                    >
                        <Spinner aria-hidden="true" v-if="processing" /> Excluir
                        carteira
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        @click="excluindo = null"
                    >
                        Cancelar
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
