<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { useLocalStorage } from '@vueuse/core';
import { useId } from 'vue';

/**
 * Extra information of the main card, folded behind a centered button at the bottom of the card.
 * The choice is kept on the device, so a user who wants the details always open sets it once.
 */
const aberto = useLocalStorage('meu-money:detalhes-do-card', false);
const id = useId();
</script>

<template>
    <div class="mt-3">
        <div
            :id="id"
            class="grid transition-[grid-template-rows] duration-[180ms] ease-out motion-reduce:transition-none"
            :class="aberto ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
            :inert="!aberto"
        >
            <div class="min-h-0 overflow-hidden">
                <slot />
            </div>
        </div>
        <button
            type="button"
            class="mx-auto -mb-2 flex min-h-11 items-center gap-1 rounded-full px-4 text-sm text-saldo-foreground/75 hover:bg-black/15 hover:text-saldo-foreground focus-visible:ring-2 focus-visible:ring-current/60 focus-visible:outline-none"
            :aria-expanded="aberto"
            :aria-controls="id"
            data-test="detalhes-do-card"
            @click="aberto = !aberto"
        >
            {{ aberto ? 'Menos detalhes' : 'Mais detalhes' }}
            <ChevronDown
                class="size-4 transition-transform duration-[180ms] motion-reduce:transition-none"
                :class="{ 'rotate-180': aberto }"
                aria-hidden="true"
            />
        </button>
    </div>
</template>
