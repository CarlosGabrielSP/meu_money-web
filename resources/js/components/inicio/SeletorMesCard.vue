<script setup lang="ts">
import { ChevronDown, ChevronLeft, ChevronRight } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';

/**
 * Month picker of the simple mode card (RN-390): the month shown opens a popover with the year
 * arrows and the 12 months; choosing one shows that month. The trigger text comes in the slot.
 */
defineOptions({ inheritAttrs: false });

const props = defineProps<{
    mes: string;
    /** While the page loads, as the month navigation of the full mode (RN-345). */
    disabled?: boolean;
    /** Side of the trigger the picker lines up with; the card puts it at the end. */
    alinhar?: 'start' | 'center' | 'end';
}>();

/** The same year range as the year field of the full mode navigation. */
const ANO_MINIMO = 1000;
const ANO_MAXIMO = 9999;

const emit = defineEmits<{
    navegar: [mes: string];
}>();

const aberto = ref(false);
const ano = ref(Number(props.mes.slice(0, 4)));

const meses = Array.from({ length: 12 }, (_, indice) =>
    new Intl.DateTimeFormat('pt-BR', { month: 'short' })
        .format(new Date(2000, indice, 1))
        .replace('.', '')
        .toUpperCase(),
);

/** Each opening starts on the year of the month shown. */
function alternar(estaAberto: boolean): void {
    if (estaAberto) {
        ano.value = Number(props.mes.slice(0, 4));
    }

    aberto.value = estaAberto;
}

function escolher(indice: number): void {
    const mes = `${ano.value}-${String(indice + 1).padStart(2, '0')}`;
    aberto.value = false;

    if (mes !== props.mes) {
        emit('navegar', mes);
    }
}
</script>

<template>
    <Popover :open="aberto" @update:open="alternar">
        <PopoverTrigger as-child>
            <button
                type="button"
                class="inline-flex min-h-11 shrink-0 items-center gap-1 rounded-md px-1.5 font-semibold focus-visible:ring-2 focus-visible:ring-current/60 focus-visible:outline-none"
                data-test="seletor-mes-card"
                :disabled="disabled"
                v-bind="$attrs"
            >
                <slot />
                <ChevronDown class="size-4 opacity-75" aria-hidden="true" />
            </button>
        </PopoverTrigger>
        <PopoverContent class="w-72" :align="alinhar ?? 'end'">
            <div class="mb-3 flex items-center justify-between">
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Ano anterior"
                    :disabled="ano <= ANO_MINIMO"
                    @click="ano--"
                >
                    <ChevronLeft />
                </Button>
                <span class="font-display text-lg font-semibold tabular-nums">
                    {{ ano }}
                </span>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Ano seguinte"
                    :disabled="ano >= ANO_MAXIMO"
                    @click="ano++"
                >
                    <ChevronRight />
                </Button>
            </div>
            <div class="grid grid-cols-4 gap-2" role="group" aria-label="Meses">
                <Button
                    v-for="(nome, indice) in meses"
                    :key="nome"
                    :variant="
                        `${ano}-${String(indice + 1).padStart(2, '0')}` === mes
                            ? 'default'
                            : 'outline'
                    "
                    class="h-12"
                    :disabled="disabled"
                    :aria-pressed="
                        `${ano}-${String(indice + 1).padStart(2, '0')}` === mes
                    "
                    @click="escolher(indice)"
                >
                    {{ nome }}
                </Button>
            </div>
        </PopoverContent>
    </Popover>
</template>
