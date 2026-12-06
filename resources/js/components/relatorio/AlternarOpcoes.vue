<script setup lang="ts" generic="Valor extends string">
defineProps<{
    valor: Valor;
    opcoes: { valor: Valor; rotulo: string }[];
    /** Accessible name of the group. */
    rotulo: string;
}>();

const emit = defineEmits<{
    mudar: [valor: Valor];
}>();
</script>

<template>
    <!-- Segmented control placed on the block it changes: the view (RN-252, RN-432) or the chart of
         the categories (RN-440). -->
    <div
        role="group"
        :aria-label="rotulo"
        class="inline-flex shrink-0 rounded-lg border p-0.5"
    >
        <button
            v-for="opcao in opcoes"
            :key="opcao.valor"
            type="button"
            class="min-h-11 rounded-md px-3 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none simples:text-base"
            :class="
                valor === opcao.valor
                    ? 'bg-primary text-primary-foreground'
                    : 'text-muted-foreground hover:bg-accent'
            "
            :aria-pressed="valor === opcao.valor"
            @click="valor !== opcao.valor && emit('mudar', opcao.valor)"
        >
            {{ opcao.rotulo }}
        </button>
    </div>
</template>
