<script setup>
import { computed } from 'vue';
import Icon from '@/Components/UI/Icon.vue';

/**
 * Sortable, sticky-ready table header cell. Emits the next sort state;
 * the page owns the request. aria-sort keeps screen readers informed.
 */
const props = defineProps({
    label: { type: String, required: true },
    field: { type: String, required: true },
    sort: { type: String, default: '' },
    dir: { type: String, default: 'desc' },
    align: { type: String, default: 'left' }, // left | right
});

const emit = defineEmits(['sort']);

const active = computed(() => props.sort === props.field);
const nextDir = computed(() => (active.value && props.dir === 'desc' ? 'asc' : 'desc'));
const ariaSort = computed(() => (active.value ? (props.dir === 'asc' ? 'ascending' : 'descending') : 'none'));
</script>

<template>
    <th
        class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px]"
        :class="align === 'right' ? 'text-right' : 'text-left'"
        :aria-sort="ariaSort"
    >
        <button
            type="button"
            class="group inline-flex items-center gap-1 text-[11px] font-semibold uppercase tracking-[0.06em] transition-colors"
            :class="[
                active ? 'text-brand-700' : 'text-neutral-400 hover:text-neutral-600',
                align === 'right' ? 'flex-row-reverse' : '',
            ]"
            @click="emit('sort', field, nextDir)"
        >
            {{ label }}
            <Icon
                :name="active ? (dir === 'asc' ? 'chevron-down' : 'chevron-down') : 'chevron-up-down'"
                size="sm"
                :class="[
                    active ? 'text-brand-600' : 'text-neutral-300 group-hover:text-neutral-400',
                    active && dir === 'asc' ? 'rotate-180' : '',
                    'transition-transform',
                ]"
            />
        </button>
    </th>
</template>
