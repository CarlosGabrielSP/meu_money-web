<script setup lang="ts">
import { computed } from 'vue';
import { Checkbox } from '@/components/ui/checkbox';
import { cn } from '@/lib/utils';
import type { TipoLancamento } from '@/types';

/**
 * Highlighted checkbox of the full mode (RN-352): 24 px box, 2 px border in
 * the entry type colour and a 44 px touch area that does not grow the row.
 * Without a type it uses the primary colour (selection mode). With text in the slot, the text sits
 * beside the box and toggles it too, as in the entry form (RN-388).
 */
const props = defineProps<{
    modelValue: boolean | 'indeterminate';
    tipo?: TipoLancamento;
    redondo?: boolean;
    disabled?: boolean;
    rotulo: string;
}>();

const emit = defineEmits<{
    'update:modelValue': [valor: boolean | 'indeterminate'];
}>();

const cores = computed((): string => {
    if (props.tipo === 'receita') {
        return 'border-(--grafico-receita) data-[state=checked]:border-(--grafico-receita) data-[state=checked]:bg-(--grafico-receita) data-[state=indeterminate]:border-(--grafico-receita) data-[state=indeterminate]:bg-(--grafico-receita) data-[state=checked]:text-background data-[state=indeterminate]:text-background';
    }

    if (props.tipo === 'despesa') {
        return 'border-(--grafico-despesa) data-[state=checked]:border-(--grafico-despesa) data-[state=checked]:bg-(--grafico-despesa) data-[state=indeterminate]:border-(--grafico-despesa) data-[state=indeterminate]:bg-(--grafico-despesa) data-[state=checked]:text-background data-[state=indeterminate]:text-background';
    }

    return 'border-primary';
});
</script>

<template>
    <label
        :class="[
            $slots.default
                ? 'flex items-center gap-2'
                : '-m-2.5 flex shrink-0 p-2.5',
            disabled ? 'cursor-not-allowed' : 'cursor-pointer',
        ]"
    >
        <Checkbox
            :model-value="modelValue"
            :disabled="disabled"
            :aria-label="rotulo"
            :class="
                cn(
                    'size-6 border-2 [&_svg]:size-4 [&_svg]:stroke-3',
                    redondo ? 'rounded-full' : 'rounded-md',
                    cores,
                )
            "
            @update:model-value="emit('update:modelValue', $event)"
        />
        <slot />
    </label>
</template>
