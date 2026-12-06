<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import SeletorMesCard from '@/components/inicio/SeletorMesCard.vue';
import { Button } from '@/components/ui/button';
import { useModoSimples } from '@/composables/useModoSimples';
import { deslocarMes, nomeDoMes } from '@/lib/datas';

/**
 * Month navigation of Início and the Simulador: arrows and the month name, which opens the month
 * picker, without "Hoje" (RN-340, RN-345). The simple mode has none: its month picker is in the
 * card (RN-390).
 */
defineProps<{
    mes: string;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    navegar: [mes: string];
}>();

const modoSimples = useModoSimples();
</script>

<template>
    <!-- Arrows around the month name, which opens the month picker (the same one of the simple
         mode card): one control to read and change the month, in place of the month and year
         fields. The simple mode picks the month in the card (RN-390). -->
    <div v-if="!modoSimples" class="flex items-center gap-1">
        <Button
            variant="ghost"
            size="icon"
            class="size-11"
            aria-label="Mês anterior"
            :disabled="disabled"
            @click="emit('navegar', deslocarMes(mes, -1))"
        >
            <ChevronLeft />
        </Button>
        <SeletorMesCard
            :mes="mes"
            :disabled="disabled"
            alinhar="center"
            class="min-w-40 justify-center font-display text-lg hover:bg-accent"
            @navegar="emit('navegar', $event)"
        >
            {{ nomeDoMes(mes) }}
        </SeletorMesCard>
        <Button
            variant="ghost"
            size="icon"
            class="size-11"
            aria-label="Mês seguinte"
            :disabled="disabled"
            @click="emit('navegar', deslocarMes(mes, 1))"
        >
            <ChevronRight />
        </Button>
    </div>
</template>
