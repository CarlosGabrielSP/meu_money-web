<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChartPie, House, Menu, Plus, Wallet } from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import { useSidebar } from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useModoSimples } from '@/composables/useModoSimples';
import { useNovoLancamento } from '@/composables/useNovoLancamento';
import { home, relatorio } from '@/routes';
import { index as carteirasIndex } from '@/routes/carteiras';

type ChaveItem = 'inicio' | 'carteiras' | 'relatorio';

type ItemBarra = {
    chave: ChaveItem;
    titulo: string;
    href: ReturnType<typeof home>;
    icone: Component;
    contador: number;
    rotuloContador: string;
};

const page = usePage();
const { setOpenMobile } = useSidebar();
const { adicionar } = useNovoLancamento();
const modoSimples = useModoSimples();
const { isCurrentUrl } = useCurrentUrl();

/**
 * What waits in the menu behind "Mais": new Recebidas, now only in that menu, and contact invites
 * (full mode only: the simple menu has no Contatos, RN-163).
 */
const recebidasNovas = computed(() => page.props.contadores.recebidas);
const convitesDeContato = computed(() =>
    modoSimples.value ? 0 : page.props.contadores.convites,
);
const pendenciasDoMais = computed(
    () => recebidasNovas.value + convitesDeContato.value,
);
const rotuloDoMais = computed(() =>
    [
        recebidasNovas.value > 0
            ? `${recebidasNovas.value} recebidas novas`
            : '',
        convitesDeContato.value > 0
            ? `${convitesDeContato.value} convites de contato pendentes`
            : '',
    ]
        .filter(Boolean)
        .join(', '),
);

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
]);

const depoisDoAdicionar = computed<ItemBarra[]>(() => [
    {
        chave: 'relatorio',
        titulo: 'Relatório',
        href: relatorio(),
        icone: ChartPie,
        contador: 0,
        rotuloContador: '',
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

/**
 * Mark of each item: a rounded square of the same size for all items, around the icon and the
 * label, up to 60 px wide and narrower when the cell is (simple mode, 18 px root, small phones); the
 * current one gets the soft primary fill (RN-414 item 11).
 */
function classeDaMarca(item: string): string[] {
    return [
        'relative flex h-12 w-full max-w-15 flex-col items-center justify-center gap-0.5 rounded-xl transition-colors',
        item === atual.value ? 'bg-primary/15' : '',
    ];
}
</script>

<template>
    <!-- Same bar in both modes: Início, Carteiras, (+), Relatório and Mais (RN-414). Simulador and
         Recebidas are in the menu behind "Mais". Five items leave room for 12 px labels. -->
    <nav
        class="fixed inset-x-2 bottom-[max(0.75rem,env(safe-area-inset-bottom))] z-20 grid grid-cols-5 rounded-2xl border border-white/40 bg-card/60 shadow-lg ring-1 shadow-black/10 ring-black/5 backdrop-blur-xl backdrop-saturate-150 md:hidden dark:border-white/10 dark:bg-card/55 dark:ring-white/5"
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
                class="flex items-start justify-center"
                aria-label="Adicionar lançamento"
                data-test="adicionar-lancamento-mobile"
                data-tutorial="adicionar"
                @click="adicionar"
            >
                <!-- 56 px, a quarter of it (14 px) above the bar edge, counting its 1 px border
                     (RN-414 item 8). The ring in the page color separates it from the bar. Its
                     shadow falls down onto the bar; in dark mode it glows in the button color. A light spot
                     up left and a darker rim make it read as a sphere. -->
                <span
                    class="-mt-[calc(0.875rem+1px)] flex size-14 items-center justify-center rounded-full bg-primary bg-[radial-gradient(circle_at_35%_28%,rgb(255_255_255/0.5),rgb(255_255_255/0)_50%),radial-gradient(circle_at_50%_45%,transparent_65%,rgb(0_0_0/0.25)_100%)] text-primary-foreground shadow-[0_6px_12px_-3px_rgb(0_0_0/0.4)] ring-4 inset-shadow-[0_-3px_6px_rgb(0_0_0/0.12)] ring-background transition-transform active:scale-95 motion-reduce:transition-none dark:shadow-[0_4px_12px_0_color-mix(in_oklab,var(--primary)_90%,transparent),0_10px_30px_6px_color-mix(in_oklab,var(--primary)_55%,transparent)]"
                >
                    <Plus
                        class="size-7 drop-shadow-[0_1px_1px_rgb(0_0_0/0.2)]"
                    />
                </span>
            </button>
            <Link
                v-for="item in grupo"
                :key="item.chave"
                :href="item.href"
                class="flex min-h-14 min-w-0 items-center justify-center text-xs"
                :class="classeDoItem(item.chave)"
                :aria-current="atual === item.chave ? 'page' : undefined"
            >
                <span :class="classeDaMarca(item.chave)">
                    <component :is="item.icone" class="size-5" />
                    <span class="max-w-full truncate px-0.5">{{
                        item.titulo
                    }}</span>
                    <span
                        v-if="item.contador > 0"
                        class="absolute -top-1 -right-1 rounded-full bg-destaque px-1.5 text-[10px] text-destaque-foreground simples:text-xs"
                        :aria-label="`${item.contador} ${item.rotuloContador}`"
                        >{{ item.contador }}</span
                    >
                </span>
            </Link>
        </template>
        <button
            type="button"
            class="flex min-h-14 min-w-0 items-center justify-center text-xs"
            :class="classeDoItem('mais')"
            :aria-current="atual === 'mais' ? 'page' : undefined"
            data-tutorial="mais"
            @click="setOpenMobile(true)"
        >
            <span :class="classeDaMarca('mais')">
                <Menu class="size-5" />
                Mais
                <span
                    v-if="pendenciasDoMais > 0"
                    class="absolute -top-1 -right-1 rounded-full bg-destaque px-1.5 text-[10px] text-destaque-foreground simples:text-xs"
                    :aria-label="rotuloDoMais"
                    >{{ pendenciasDoMais }}</span
                >
            </span>
        </button>
    </nav>
</template>
