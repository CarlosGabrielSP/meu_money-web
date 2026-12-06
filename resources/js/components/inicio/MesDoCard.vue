<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import SeletorMesCard from '@/components/inicio/SeletorMesCard.vue';
import { deslocarMes } from '@/lib/datas';

/**
 * Month navigation of the full mode card: arrows to the previous and next month around the month
 * name, which opens the same month picker of the simple mode. The trigger text comes in the slot.
 */
const props = defineProps<{
    mes: string;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    navegar: [mes: string];
}>();
</script>

<template>
    <div class="flex items-center">
        <button
            type="button"
            class="grid size-11 shrink-0 place-items-center rounded-md hover:bg-black/15 focus-visible:ring-2 focus-visible:ring-current/60 focus-visible:outline-none disabled:opacity-50"
            aria-label="Mês anterior"
            :disabled="disabled"
            @click="emit('navegar', deslocarMes(props.mes, -1))"
        >
            <ChevronLeft class="size-5" aria-hidden="true" />
        </button>
        <SeletorMesCard
            :mes="mes"
            :disabled="disabled"
            alinhar="center"
            class="hover:bg-black/15"
            @navegar="emit('navegar', $event)"
        >
            <slot />
        </SeletorMesCard>
        <button
            type="button"
            class="grid size-11 shrink-0 place-items-center rounded-md hover:bg-black/15 focus-visible:ring-2 focus-visible:ring-current/60 focus-visible:outline-none disabled:opacity-50"
            aria-label="Mês seguinte"
            :disabled="disabled"
            @click="emit('navegar', deslocarMes(props.mes, 1))"
        >
            <ChevronRight class="size-5" aria-hidden="true" />
        </button>
    </div>
</template>
