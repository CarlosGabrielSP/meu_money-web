import { useResizeObserver, useScroll } from '@vueuse/core';
import type { CSSProperties, Ref, WatchSource } from 'vue';
import { computed, watch } from 'vue';

/**
 * Fades the edge of a horizontal rail that still has items beyond it, so a cut item reads as
 * "scroll for more" and not as a broken layout (RN-405). Re-measures on resize (rotation, window)
 * and when the given sources change the content without changing the rail size.
 */
export function useBordaDeRolagem(
    trilho: Ref<HTMLElement | null>,
    mudancas: WatchSource | WatchSource[],
): Ref<CSSProperties> {
    const rolagem = useScroll(trilho);
    const { arrivedState } = rolagem;

    useResizeObserver(trilho, () => rolagem.measure());
    watch(mudancas, () => rolagem.measure(), { flush: 'post' });

    return computed(() => {
        const esquerda = arrivedState.left ? '#000' : 'transparent';
        const direita = arrivedState.right ? '#000' : 'transparent';
        const gradiente = `linear-gradient(to right, ${esquerda}, #000 2rem, #000 calc(100% - 2rem), ${direita})`;

        return { maskImage: gradiente, WebkitMaskImage: gradiente };
    });
}
