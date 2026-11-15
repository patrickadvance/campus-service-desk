<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

type SelectOption = { value: string | number; label: string };

const props = withDefaults(
    defineProps<{
        options: SelectOption[];
        placeholder?: string;
        class?: HTMLAttributes['class'];
    }>(),
    {
        placeholder: undefined,
        class: undefined,
    },
);

const model = defineModel<string | number | null>();
</script>

<template>
    <select
        v-model="model"
        data-slot="select"
        :class="
            cn(
                'h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive md:text-sm dark:bg-input/30 [&>option]:bg-background [&>option]:text-foreground',
                props.class,
            )
        "
    >
        <option v-if="placeholder !== undefined" value="">
            {{ placeholder }}
        </option>
        <option
            v-for="option in options"
            :key="option.value"
            :value="option.value"
        >
            {{ option.label }}
        </option>
    </select>
</template>
