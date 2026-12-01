<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import CampoSelecao from '@/components/CampoSelecao.vue';
import { Button } from '@/components/ui/button';
import { useModoSimples } from '@/composables/useModoSimples';
import { deslocarMes, nomeDoMes } from '@/lib/datas';

/**
 * Month navigation of Início and the Simulador: arrows and month and year selectors, without
 * "Hoje" (RN-340, RN-345). The simple mode has none: its month picker is in the card (RN-390).
 */
const props = defineProps<{
    mes: string;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    navegar: [mes: string];
}>();

const modoSimples = useModoSimples();

const nomesDosMeses = Array.from({ length: 12 }, (_, indice) =>
    new Intl.DateTimeFormat('pt-BR', { month: 'short' })
        .format(new Date(2000, indice, 1))
        .replace('.', ''),
);

/**
 * Goes to the typed year; an invalid one puts the year of the shown month back in the field.
 */
function escolherAno(campo: HTMLInputElement): void {
    if (/^\d{4}$/.test(campo.value)) {
        emit('navegar', `${campo.value}-${props.mes.slice(5, 7)}`);

        return;
    }

    campo.value = props.mes.slice(0, 4);
}
</script>

<template>
    <!-- The simple mode picks the month in the card (RN-390). -->
    <div v-if="!modoSimples" class="flex flex-wrap items-center gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <Button
                variant="ghost"
                size="icon"
                aria-label="Mês anterior"
                :disabled="disabled"
                @click="emit('navegar', deslocarMes(mes, -1))"
            >
                <ChevronLeft />
            </Button>
            <span
                class="min-w-36 text-center font-display text-lg font-semibold"
            >
                {{ nomeDoMes(mes) }}
            </span>
            <Button
                variant="ghost"
                size="icon"
                aria-label="Mês seguinte"
                :disabled="disabled"
                @click="emit('navegar', deslocarMes(mes, 1))"
            >
                <ChevronRight />
            </Button>
        </div>
        <div class="ml-auto flex items-center gap-1">
            <CampoSelecao
                :model-value="mes.slice(5, 7)"
                :opcoes="
                    nomesDosMeses.map((nome, indice) => ({
                        valor: String(indice + 1).padStart(2, '0'),
                        rotulo: nome,
                    }))
                "
                rotulo="Mês"
                :disabled="disabled"
                class="h-8 w-auto"
                @update:model-value="
                    (numero) =>
                        numero !== null &&
                        emit('navegar', `${mes.slice(0, 4)}-${numero}`)
                "
            />
            <label>
                <span class="sr-only">Ano</span>
                <input
                    type="number"
                    min="1000"
                    max="9999"
                    :value="mes.slice(0, 4)"
                    :disabled="disabled"
                    class="h-8 w-20 rounded-md border bg-transparent px-2 text-sm"
                    @change="escolherAno($event.target as HTMLInputElement)"
                />
            </label>
        </div>
    </div>
</template>
