<script setup lang="ts">
import { Info } from '@lucide/vue';
import { useId } from 'vue';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';

defineProps<{
    titulo: string;
    /** Short line under the title, such as what the values mean. */
    descricao?: string;
    /** Explanation kept behind an info button next to the title, for blocks that need more words. */
    ajuda?: string;
}>();

const id = useId();
</script>

<template>
    <section
        class="grid content-start gap-4 rounded-2xl border bg-card p-4 md:p-5"
        :aria-labelledby="id"
    >
        <header class="flex flex-wrap items-start justify-between gap-3">
            <span class="grid min-w-0 gap-0.5">
                <span class="flex items-center gap-1">
                    <h3 :id="id" class="font-display text-base font-semibold">
                        {{ titulo }}
                    </h3>
                    <Popover v-if="ajuda">
                        <PopoverTrigger as-child>
                            <button
                                type="button"
                                class="-mx-2 -my-2 grid size-11 place-content-center rounded-full text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                <Info class="size-4" aria-hidden="true" />
                                <span class="sr-only">Sobre {{ titulo }}</span>
                            </button>
                        </PopoverTrigger>
                        <PopoverContent
                            class="w-72 max-w-[calc(100vw-2rem)] text-sm"
                            align="start"
                        >
                            <p class="font-semibold">{{ titulo }}</p>
                            <p class="mt-1 text-muted-foreground">
                                {{ ajuda }}
                            </p>
                        </PopoverContent>
                    </Popover>
                </span>
                <p v-if="descricao" class="text-sm text-muted-foreground">
                    {{ descricao }}
                </p>
            </span>
            <!-- A control that changes only this block, such as the view toggle. -->
            <slot name="acao" />
        </header>
        <slot />
    </section>
</template>
