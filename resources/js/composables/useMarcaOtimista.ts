import type { RequestPayload } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import type { Ref } from 'vue';
import { toast } from 'vue-sonner';

/**
 * Props of Início that depend on the paid status: the list, the cards, the highlights and the
 * invoice and "a receber" rows (RN-389).
 */
export const PROPS_DO_STATUS = [
    'lancamentos',
    'saldos',
    'fatura',
    'destaques',
    'faturasVinculadas',
    'aReceber',
];

export type UseMarcaOtimistaReturn<Valor> = {
    /** What the box shows: the new value at once, the server's one after the reload. */
    exibido: Ref<Valor>;
    /** Sends the change without reloading the page; a refusal puts the box back. */
    enviar: (url: string, dados: RequestPayload, novo: Valor) => void;
};

/**
 * Paid/received box of the list: it changes at once, and only the props that depend on the status
 * reload in the background, with no progress bar and the scroll kept (RN-389).
 */
export function useMarcaOtimista<Valor>(
    real: () => Valor,
    mensagemDeErro: string,
): UseMarcaOtimistaReturn<Valor> {
    const exibido = ref(real()) as Ref<Valor>;
    let ultimoPedido = 0;
    let pendentes = 0;

    // The server value wins when nothing is in flight; a newer click keeps its own value meanwhile.
    watch(real, (valor) => {
        if (pendentes === 0) {
            exibido.value = valor;
        }
    });

    function enviar(url: string, dados: RequestPayload, novo: Valor): void {
        const pedido = ++ultimoPedido;
        pendentes++;
        exibido.value = novo;

        router.patch(url, dados, {
            only: PROPS_DO_STATUS,
            preserveScroll: true,
            preserveState: true,
            showProgress: false,
            async: true,
            onError: (erros) => {
                toast.error(Object.values(erros)[0] ?? mensagemDeErro);
            },
            onHttpException: () => {
                toast.error(mensagemDeErro);
            },
            onNetworkError: () => {
                toast.error(mensagemDeErro);
            },
            // When the newest request ends, the box shows what the server has: the saved value
            // after a success, the previous one after any failure (validation, HTTP error,
            // network, cancel), also when the server kept the old value.
            onFinish: () => {
                pendentes--;

                if (pedido === ultimoPedido) {
                    exibido.value = real();
                }
            },
        });
    }

    return { exibido, enviar };
}
