<script setup lang="ts">
import { computed } from 'vue';
import { coresCarteira, iconesCarteira } from './aparencia';

const props = defineProps<{
    cor: string;
    icone: string;
    /** White translucent circle, for an icon over the wallet gradient (RN-397). */
    translucido?: boolean;
}>();

const icone = computed(
    () => iconesCarteira[props.icone] ?? iconesCarteira.wallet,
);
</script>

<template>
    <span
        :class="[
            'inline-flex size-9 shrink-0 items-center justify-center rounded-full text-white',
            translucido
                ? 'bg-white/20'
                : (coresCarteira[cor] ?? coresCarteira.blue),
        ]"
    >
        <component :is="icone" class="size-5" />
    </span>
</template>
