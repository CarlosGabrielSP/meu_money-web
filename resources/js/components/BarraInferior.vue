<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Calculator,
    ChartPie,
    House,
    Inbox,
    Menu,
    Plus,
    Wallet,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import { useSidebar } from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useEnderecoSimulador } from '@/composables/useEnderecoSimulador';
import { useModoSimples } from '@/composables/useModoSimples';
import { useNovoLancamento } from '@/composables/useNovoLancamento';
import { home, relatorio } from '@/routes';
import { index as carteirasIndex } from '@/routes/carteiras';
import { index as recebidasIndex } from '@/routes/recebidas';

type ChaveItem =
    | 'inicio'
    | 'carteiras'
    | 'relatorio'
    | 'simulador'
    | 'recebidas';

type ItemBarra = {
    chave: ChaveItem;
    titulo: string;
    href: ReturnType<typeof home>;
    icone: Component;
    contador: number;
    rotuloContador: string;
    tutorial?: string;
};

const page = usePage();
const { setOpenMobile } = useSidebar();
const { adicionar } = useNovoLancamento();
const modoSimples = useModoSimples();
const { isCurrentUrl } = useCurrentUrl();

/** Contact invites, full mode only: the simple menu has no Contatos (RN-163, RN-357). */
const pendenciasDoMais = computed(() =>
    modoSimples.value ? 0 : page.props.contadores.convites,
);

/** The Simulador opens on the wallet or card of Início, as in the side menu (RN-357). */
const hrefSimulador = useEnderecoSimulador();

const antesDoAdicionar = computed<ItemBarra[]>(() => [
    {
        chave: 'inicio',
        titulo: 'Início',
        href: home(),
        icone: House,
        contador: 0,
        rotuloContador: '',
    },
    {
        chave: 'carteiras',
        titulo: 'Carteiras',
        href: carteirasIndex(),
        icone: Wallet,
        contador: page.props.contadores.membros,
        rotuloContador: 'convites de membro pendentes',
    },
    {
        chave: 'relatorio',
        titulo: 'Relatório',
        href: relatorio(),
        icone: ChartPie,
        contador: 0,
        rotuloContador: '',
    },
]);

const depoisDoAdicionar = computed<ItemBarra[]>(() => [
    {
        chave: 'simulador',
        titulo: 'Simulador',
        href: hrefSimulador.value,
        icone: Calculator,
        contador: 0,
        rotuloContador: '',
    },
    {
        chave: 'recebidas',
        titulo: 'Recebidas',
        href: recebidasIndex(),
        icone: Inbox,
        contador: page.props.contadores.recebidas,
        rotuloContador: 'recebidas novas',
        tutorial: 'recebidas',
    },
]);

/**
 * The item of the current page, by URL path (wallet and month parameters do not count); any page
 * outside the bar items marks "Mais" (DEC-096, RN-357).
 */
const atual = computed<ChaveItem | 'mais'>(() => {
    const item = [...antesDoAdicionar.value, ...depoisDoAdicionar.value].find(
        (candidato) => isCurrentUrl(candidato.href),
    );

    return item?.chave ?? 'mais';
});

/** Current item: primary color and bold label; the others stay muted (DEC-096). */
function classeDoItem(item: string): string {
    return item === atual.value
        ? 'font-semibold text-primary'
        : 'text-muted-foreground';
}

/** Current item: icon inside a soft primary pill (DEC-096). */
function classeDoIcone(item: string): string {
    return item === atual.value ? 'bg-primary/15' : '';
}
</script>

<template>
    <!-- Same bar in both modes (RN-357): Início, Carteiras, Relatório, (+), Simulador, Recebidas
         and Mais. Seven items, so the labels are 10 px. -->
    <nav
        class="fixed inset-x-2 bottom-[max(0.75rem,env(safe-area-inset-bottom))] z-20 grid grid-cols-7 rounded-2xl border border-white/40 bg-card/60 shadow-lg ring-1 shadow-black/10 ring-black/5 backdrop-blur-xl backdrop-saturate-150 md:hidden dark:border-white/10 dark:bg-card/55 dark:ring-white/5"
        aria-label="Navegação principal"
        data-tutorial="menu"
        data-tutorial-fixo
    >
        <template
            v-for="(grupo, indice) in [antesDoAdicionar, depoisDoAdicionar]"
            :key="indice"
        >
            <button
                v-if="indice === 1"
                type="button"
                class="flex items-center justify-center"
                aria-label="Adicionar lançamento"
                data-test="adicionar-lancamento-mobile"
                data-tutorial="adicionar"
                @click="adicionar"
            >
                <span
                    class="flex size-11 items-center justify-center rounded-full bg-primary text-primary-foreground shadow simples:size-12"
                >
                    <Plus class="size-6" />
                </span>
            </button>
            <Link
                v-for="item in grupo"
                :key="item.chave"
                :href="item.href"
                class="relative flex min-w-0 flex-col items-center gap-0.5 py-2 text-[10px]"
                :class="classeDoItem(item.chave)"
                :aria-current="atual === item.chave ? 'page' : undefined"
                :data-tutorial="item.tutorial"
            >
                <span
                    class="flex h-7 w-10 items-center justify-center rounded-full transition-colors"
                    :class="classeDoIcone(item.chave)"
                    ><component :is="item.icone" class="size-5"
                /></span>
                <span class="max-w-full truncate px-0.5">{{
                    item.titulo
                }}</span>
                <span
                    v-if="item.contador > 0"
                    class="absolute top-1 right-0.5 rounded-full bg-destaque px-1.5 text-[10px] text-destaque-foreground simples:text-xs"
                    :aria-label="`${item.contador} ${item.rotuloContador}`"
                    >{{ item.contador }}</span
                >
            </Link>
        </template>
        <button
            type="button"
            class="relative flex min-w-0 flex-col items-center gap-0.5 py-2 text-[10px]"
            :class="classeDoItem('mais')"
            :aria-current="atual === 'mais' ? 'page' : undefined"
            data-tutorial="mais"
            @click="setOpenMobile(true)"
        >
            <span
                class="flex h-7 w-10 items-center justify-center rounded-full transition-colors"
                :class="classeDoIcone('mais')"
                ><Menu class="size-5"
            /></span>
            Mais
            <span
                v-if="pendenciasDoMais > 0"
                class="absolute top-1 right-0.5 rounded-full bg-destaque px-1.5 text-[10px] text-destaque-foreground"
                :aria-label="`${pendenciasDoMais} convites de contato pendentes`"
                >{{ pendenciasDoMais }}</span
            >
        </button>
    </nav>
</template>
