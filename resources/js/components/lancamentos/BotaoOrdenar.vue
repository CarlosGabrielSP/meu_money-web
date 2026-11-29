<script setup lang="ts">
import { ArrowDown, ArrowDownUp, ArrowUp } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { criteriosOrdem } from '@/lib/ordemLista';
import type { CriterioOrdem, OrdemLista } from '@/lib/ordemLista';

const props = defineProps<{
    ordem: OrdemLista;
    /** A card and a mirror have no status, so no "Status" option (RN-379 item 8). */
    semStatus: boolean;
}>();

const emit = defineEmits<{
    escolher: [criterio: CriterioOrdem];
    inverter: [];
}>();

const opcoes = computed(() =>
    criteriosOrdem.filter(
        ({ criterio }) => !props.semStatus || criterio !== 'status',
    ),
);

const rotulo = computed(
    () =>
        criteriosOrdem.find(({ criterio }) => criterio === props.ordem.criterio)
            ?.rotulo ?? 'Data',
);

const descricaoSentido = computed(() =>
    props.ordem.sentido === 'asc' ? 'crescente' : 'decrescente',
);

function escolher(valor: unknown): void {
    emit('escolher', valor as CriterioOrdem);
}

/**
 * Inverting keeps the menu open, so the person sees the new direction (RN-379 item 2).
 */
function inverter(evento: Event): void {
    evento.preventDefault();
    emit('inverter');
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger :as-child="true">
            <Button
                variant="outline"
                size="sm"
                :aria-label="`Ordenar: ${rotulo}, ${descricaoSentido}`"
                data-test="ordenar"
            >
                <ArrowDownUp />
                <span class="hidden sm:inline">{{ rotulo }}</span>
                <ArrowUp v-if="ordem.sentido === 'asc'" />
                <ArrowDown v-else />
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="start" class="w-56">
            <DropdownMenuLabel>Ordenar por</DropdownMenuLabel>
            <DropdownMenuRadioGroup
                :model-value="ordem.criterio"
                @update:model-value="escolher"
            >
                <DropdownMenuRadioItem
                    v-for="opcao in opcoes"
                    :key="opcao.criterio"
                    :value="opcao.criterio"
                >
                    {{ opcao.rotulo }}
                </DropdownMenuRadioItem>
            </DropdownMenuRadioGroup>
            <DropdownMenuSeparator />
            <DropdownMenuItem @select="inverter">
                <ArrowDownUp /> Inverter sentido
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
