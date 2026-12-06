<script setup lang="ts">
import CategoriaIcone from '@/components/categorias/CategoriaIcone.vue';
import { cn } from '@/lib/utils';
import type { TipoLancamento } from '@/types';

const props = defineProps<{
    icone: string | null;
    tipo: TipoLancamento;
    class?: string;
}>();
</script>

<template>
    <!-- Category icon tinted by the type, with a "+" or "−" badge so the type never depends on
         color alone. -->
    <span class="relative inline-flex shrink-0">
        <CategoriaIcone
            :icone="icone"
            :class="
                cn(
                    'border transition-[background-color,scale] motion-reduce:transition-none',
                    tipo === 'receita'
                        ? 'border-emerald-600/30 bg-emerald-600/10 text-emerald-800 dark:border-emerald-400/30 dark:bg-emerald-400/10 dark:text-emerald-200'
                        : 'border-red-600/30 bg-red-600/10 text-red-800 dark:border-red-400/30 dark:bg-red-400/10 dark:text-red-200',
                    props.class,
                )
            "
        />
        <span
            aria-hidden="true"
            class="absolute -right-0.5 -bottom-0.5 flex size-4 items-center justify-center rounded-full text-[11px] leading-none font-bold text-white ring-2 ring-background"
            :class="tipo === 'receita' ? 'bg-emerald-600' : 'bg-red-600'"
            >{{ tipo === 'receita' ? '+' : '−' }}</span
        >
    </span>
</template>
