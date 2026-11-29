import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { ComputedRef } from 'vue';
import { simulacoes } from '@/routes';
import type { CarteiraResumo } from '@/types';

/**
 * Address of the Simulador in the menus: from Início, the wallet or card on screen and its month
 * (RN-341, RN-350, RN-357); from other pages, the Simulador's own choice.
 */
export function useEnderecoSimulador(): ComputedRef<
    ReturnType<typeof simulacoes>
> {
    const page = usePage();

    return computed(() => {
        const carteira = page.props.carteira as CarteiraResumo | undefined;
        const mes = page.props.mes as string | undefined;

        return simulacoes(
            page.component === 'Inicio' && carteira
                ? {
                      query: {
                          carteira: carteira.id,
                          ...(mes ? { mes } : {}),
                      },
                  }
                : undefined,
        );
    });
}
