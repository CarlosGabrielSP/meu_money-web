<script setup lang="ts">
import { CreditCard, Star, Wallet } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';

/**
 * The badges in the top right corner of a wallet's card on the Carteiras page (RN-396):
 * "Padrão" in contrast with the theme, then the type by its nature, green for a wallet and
 * blue for a card or a mirror.
 */
defineProps<{
    tipo: 'comum' | 'cartao';
    padrao?: boolean;
    autorDoEspelho?: string | null;
}>();
</script>

<template>
    <div class="flex shrink-0 flex-wrap justify-end gap-1 self-start">
        <Badge
            v-if="padrao"
            class="border-transparent bg-black text-white dark:bg-white dark:text-black"
        >
            <Star />
            Padrão
        </Badge>
        <Badge
            v-if="tipo === 'cartao'"
            class="border-transparent bg-blue-600 text-white"
        >
            <CreditCard />
            {{ autorDoEspelho ? `Cartão de ${autorDoEspelho}` : 'Cartão' }}
        </Badge>
        <Badge v-else class="border-transparent bg-emerald-600 text-white">
            <Wallet />
            Carteira
        </Badge>
    </div>
</template>
