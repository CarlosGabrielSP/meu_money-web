<script setup lang="ts" generic="Valor extends string | number">
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';

export type OpcaoSelecao<V> = {
    valor: V | null;
    rotulo: string;
    /** Heading of the group the option belongs to; options without one are not grouped. */
    grupo?: string;
};

/**
 * Select of the UI library in place of the native one (DEC-078). The library does not accept an
 * empty value, so `null` (for example "Todos" in a filter) travels as an internal key.
 */
const props = defineProps<{
    modelValue: Valor | null;
    opcoes: OpcaoSelecao<Valor>[];
    id?: string;
    name?: string;
    placeholder?: string;
    /** Accessible name when there is no visible label. */
    rotulo?: string;
    required?: boolean;
    disabled?: boolean;
    class?: HTMLAttributes['class'];
}>();

const emit = defineEmits<{
    'update:modelValue': [valor: Valor | null];
}>();

const VAZIO = '__vazio__';

function chave(valor: Valor | null): string {
    return valor === null ? VAZIO : String(valor);
}

const selecionada = computed(() =>
    props.opcoes.some((opcao) => opcao.valor === props.modelValue)
        ? chave(props.modelValue)
        : undefined,
);

/** Consecutive options of the same group, under one heading. */
const grupos = computed(() =>
    props.opcoes.reduce<{ rotulo?: string; opcoes: OpcaoSelecao<Valor>[] }[]>(
        (lista, opcao) => {
            const ultimo = lista.at(-1);

            if (ultimo !== undefined && ultimo.rotulo === opcao.grupo) {
                ultimo.opcoes.push(opcao);
            } else {
                lista.push({ rotulo: opcao.grupo, opcoes: [opcao] });
            }

            return lista;
        },
        [],
    ),
);

function escolher(valor: unknown): void {
    const opcao = props.opcoes.find((item) => chave(item.valor) === valor);

    if (opcao !== undefined) {
        emit('update:modelValue', opcao.valor);
    }
}
</script>

<template>
    <Select
        :model-value="selecionada"
        :name="name"
        :required="required"
        :disabled="disabled"
        @update:model-value="escolher"
    >
        <SelectTrigger
            :id="id"
            :aria-label="rotulo"
            :class="cn('w-full min-w-0', props.class)"
        >
            <SelectValue :placeholder="placeholder" />
        </SelectTrigger>
        <SelectContent>
            <SelectGroup v-for="(grupo, indice) in grupos" :key="indice">
                <SelectLabel v-if="grupo.rotulo">{{
                    grupo.rotulo
                }}</SelectLabel>
                <SelectItem
                    v-for="opcao in grupo.opcoes"
                    :key="chave(opcao.valor)"
                    :value="chave(opcao.valor)"
                >
                    {{ opcao.rotulo }}
                </SelectItem>
            </SelectGroup>
        </SelectContent>
    </Select>
</template>
