import { usePage } from '@inertiajs/vue3';
import { useStorage } from '@vueuse/core';
import { computed } from 'vue';
import type { ComputedRef, Ref } from 'vue';
import { criteriosOrdem, ORDEM_PADRAO, ordemValida } from '@/lib/ordemLista';
import type { CriterioOrdem, OrdemLista } from '@/lib/ordemLista';
import type { Auth } from '@/types';

export type UseOrdemListaReturn = {
    /** The choice saved in the browser, one per user on each device (RN-379 item 9). */
    escolhida: ComputedRef<OrdemLista>;
    /** The order the list uses: on a card, a saved "Status" falls back to "Data" (RN-379 item 8). */
    efetiva: ComputedRef<OrdemLista>;
    escolher: (criterio: CriterioOrdem) => void;
    inverter: () => void;
};

const PREFIXO = 'meu-money:ordem-lista';

/**
 * Only the first page load is hydrated from the server render, which uses the default order;
 * later mounts read the saved order at once, so the list does not jump.
 */
let primeiraMontagem = true;

/**
 * Order of the entry list chosen in the "Ordenar" button (RN-379).
 */
export function useOrdemLista(semStatus: Ref<boolean>): UseOrdemListaReturn {
    const auth = usePage().props.auth as Auth;
    const salva = useStorage<OrdemLista>(
        `${PREFIXO}:${auth.user.id}`,
        ORDEM_PADRAO,
        undefined,
        {
            mergeDefaults: false,
            initOnMounted: primeiraMontagem,
        },
    );

    primeiraMontagem = false;

    const escolhida = computed(() => ordemValida(salva.value));

    const efetiva = computed(() =>
        semStatus.value && escolhida.value.criterio === 'status'
            ? ORDEM_PADRAO
            : escolhida.value,
    );

    function escolher(criterio: CriterioOrdem): void {
        const opcao = criteriosOrdem.find((item) => item.criterio === criterio);

        if (opcao !== undefined) {
            salva.value = { criterio, sentido: opcao.sentido };
        }
    }

    function inverter(): void {
        salva.value = {
            ...efetiva.value,
            sentido: efetiva.value.sentido === 'asc' ? 'desc' : 'asc',
        };
    }

    return { escolhida, efetiva, escolher, inverter };
}
