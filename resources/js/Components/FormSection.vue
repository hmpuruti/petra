<script setup>
import { computed, useSlots } from 'vue';
import SectionTitle from './SectionTitle.vue';

defineEmits(['submitted']);

const hasActions = computed(() => !! useSlots().actions);
</script>

<template>
    <div class="md:grid md:grid-cols-3 md:gap-6">
        <SectionTitle>
            <template #title>
                <slot name="title" />
            </template>
            <template #description>
                <slot name="description" />
            </template>
        </SectionTitle>

        <div class="mt-5 md:mt-0 md:col-span-2">
            <form @submit.prevent="$emit('submitted')">
                <div
                    class="border border-neutral-150 bg-white px-4 py-5 shadow-card sm:p-6"
                    :class="hasActions ? 'border-b-0 sm:rounded-tl-[10px] sm:rounded-tr-[10px]' : 'sm:rounded-[10px]'"
                >
                    <div class="grid grid-cols-6 gap-6">
                        <slot name="form" />
                    </div>
                </div>

                <div v-if="hasActions" class="flex items-center justify-end gap-2.5 border border-neutral-150 bg-neutral-25 px-4 py-3 text-end shadow-card sm:rounded-bl-[10px] sm:rounded-br-[10px] sm:px-6">
                    <slot name="actions" />
                </div>
            </form>
        </div>
    </div>
</template>
