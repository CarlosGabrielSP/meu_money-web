import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        // A warning may list several reasons, so it stays longer and can be closed (RN-463).
        toast[data.type](
            data.message,
            data.type === 'warning'
                ? { duration: 10_000, closeButton: true }
                : undefined,
        );
    });
}
