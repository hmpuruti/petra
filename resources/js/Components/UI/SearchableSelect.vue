<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import Icon from '@/Components/UI/Icon.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    modelValue: { type: [String, Number, null], default: null },
    options: { type: Array, default: () => [] },
    optionValue: { type: String, default: 'value' },
    optionLabel: { type: String, default: 'label' },
    placeholder: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
    size: { type: String, default: 'md' }, // 'sm' | 'md'
    searchKeys: { type: Array, default: () => [] },
    allowCreate: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'change', 'create']);

const { t } = useI18n();

const open = ref(false);
const query = ref('');
const activeIndex = ref(-1);
const root = ref(null);
const panel = ref(null);
const searchInput = ref(null);

const valueOf = (o) => (o == null ? o : o[props.optionValue]);
const labelOf = (o) => (o == null ? '' : o[props.optionLabel]);

// Loose comparison so numeric values bound from string params still match.
const isSelected = (o) => valueOf(o) == props.modelValue;

const selectedOption = computed(() => props.options.find((o) => isSelected(o)) ?? null);

// A created value is a raw non-empty string that matches no option (existing
// values are numeric ids). Show it as the selection so the trigger isn't blank.
const isCreatedValue = computed(() =>
    props.allowCreate
    && selectedOption.value === null
    && typeof props.modelValue === 'string'
    && props.modelValue.trim() !== ''
);

const displayLabel = computed(() => {
    if (selectedOption.value) {
        return labelOf(selectedOption.value);
    }
    return isCreatedValue.value ? props.modelValue : '';
});

const hasSelection = computed(() => selectedOption.value !== null || isCreatedValue.value);

const filteredOptions = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) {
        return props.options;
    }
    return props.options.filter((o) => {
        if (String(labelOf(o)).toLowerCase().includes(q)) {
            return true;
        }
        return props.searchKeys.some((key) =>
            o != null && o[key] != null && String(o[key]).toLowerCase().includes(q)
        );
    });
});

// Offer a "create" row when the query is non-empty and doesn't exactly match
// an existing option's label (case-insensitive).
const canCreate = computed(() => {
    const q = query.value.trim();
    if (!props.allowCreate || !q) {
        return false;
    }
    return !props.options.some((o) => String(labelOf(o)).toLowerCase() === q.toLowerCase());
});

const sizeClasses = computed(() =>
    props.size === 'sm'
        ? 'h-8 px-2.5 text-[12.5px]'
        : 'h-10 px-3 text-sm'
);

function createFromQuery() {
    const value = query.value.trim();
    if (!value) {
        return;
    }
    emit('update:modelValue', value);
    emit('change', value);
    emit('create', value);
    closeMenu();
}

function openMenu() {
    if (props.disabled) {
        return;
    }
    open.value = true;
    query.value = '';
    const selectedIndex = filteredOptions.value.findIndex((o) => isSelected(o));
    activeIndex.value = selectedIndex >= 0 ? selectedIndex : 0;
    nextTick(() => searchInput.value?.focus());
}

function closeMenu() {
    open.value = false;
    activeIndex.value = -1;
    query.value = '';
}

function toggle() {
    open.value ? closeMenu() : openMenu();
}

function selectOption(option) {
    const value = valueOf(option);
    emit('update:modelValue', value);
    emit('change', value);
    closeMenu();
}

function moveActive(delta) {
    // The create row (when shown) is a virtual option at index === length.
    const count = filteredOptions.value.length + (canCreate.value ? 1 : 0);
    if (!count) {
        return;
    }
    let next = activeIndex.value + delta;
    if (next < 0) {
        next = 0;
    }
    if (next > count - 1) {
        next = count - 1;
    }
    activeIndex.value = next;
    scrollActiveIntoView();
}

function scrollActiveIntoView() {
    nextTick(() => {
        const el = panel.value?.querySelector(`[data-index="${activeIndex.value}"]`);
        el?.scrollIntoView({ block: 'nearest' });
    });
}

function onTriggerKeydown(e) {
    if (props.disabled) {
        return;
    }
    switch (e.key) {
        case 'Enter':
        case ' ':
        case 'Spacebar':
            if (!open.value) {
                e.preventDefault();
                openMenu();
            }
            break;
        case 'ArrowDown':
            e.preventDefault();
            open.value ? moveActive(1) : openMenu();
            break;
        case 'ArrowUp':
            e.preventDefault();
            open.value ? moveActive(-1) : openMenu();
            break;
        case 'Escape':
            if (open.value) {
                e.preventDefault();
                closeMenu();
            }
            break;
        case 'Tab':
            if (open.value) {
                closeMenu();
            }
            break;
        default:
            break;
    }
}

function onSearchKeydown(e) {
    switch (e.key) {
        case 'ArrowDown':
            e.preventDefault();
            moveActive(1);
            break;
        case 'ArrowUp':
            e.preventDefault();
            moveActive(-1);
            break;
        case 'Enter':
            e.preventDefault();
            if (activeIndex.value >= 0 && filteredOptions.value[activeIndex.value] !== undefined) {
                selectOption(filteredOptions.value[activeIndex.value]);
            } else if (canCreate.value) {
                createFromQuery();
            }
            break;
        case 'Escape':
            e.preventDefault();
            closeMenu();
            break;
        case 'Tab':
            closeMenu();
            break;
        default:
            break;
    }
}

watch(query, () => {
    if (filteredOptions.value.length) {
        activeIndex.value = 0;
    } else {
        // No matches: land on the create row if one is offered.
        activeIndex.value = canCreate.value ? 0 : -1;
    }
});

const onClickOutside = (e) => {
    if (open.value && root.value && !root.value.contains(e.target)) {
        closeMenu();
    }
};

onMounted(() => document.addEventListener('mousedown', onClickOutside));
onUnmounted(() => document.removeEventListener('mousedown', onClickOutside));

watch(
    () => props.disabled,
    (disabled) => {
        if (disabled) {
            closeMenu();
        }
    }
);
</script>

<template>
    <div ref="root" class="relative">
        <button
            type="button"
            :disabled="disabled"
            class="flex w-full items-center justify-between gap-2 rounded-lg border bg-white text-left text-neutral-900 shadow-[inset_0_1px_2px_rgb(13_21_38/0.03)] transition focus:outline-none disabled:cursor-not-allowed disabled:bg-neutral-50 disabled:text-neutral-400 disabled:shadow-none border-neutral-200 hover:border-neutral-300 focus:border-brand-600 focus:shadow-ring"
            :class="sizeClasses"
            aria-haspopup="listbox"
            :aria-expanded="open"
            @click="toggle"
            @keydown="onTriggerKeydown"
        >
            <span v-if="hasSelection" class="truncate">{{ displayLabel }}</span>
            <span v-else class="truncate text-neutral-400">{{ placeholder }}</span>
            <Icon name="chevron-down" size="sm" class="shrink-0 text-neutral-400" />
        </button>

        <div
            v-show="open"
            ref="panel"
            class="absolute z-50 mt-2 max-h-60 w-max min-w-full max-w-72 overflow-auto rounded-[10px] border border-neutral-100 bg-white p-1 shadow-overlay"
            role="listbox"
        >
            <div class="mb-1 flex items-center gap-2 rounded-md border border-neutral-200 px-2.5 py-1.5">
                <Icon name="magnifying-glass" size="sm" class="shrink-0 text-neutral-400" />
                <input
                    ref="searchInput"
                    v-model="query"
                    type="text"
                    class="w-full border-0 bg-transparent p-0 text-sm text-neutral-900 placeholder:text-neutral-400 focus:outline-none focus:ring-0"
                    :placeholder="placeholder"
                    @keydown="onSearchKeydown"
                >
            </div>

            <button
                v-for="(option, index) in filteredOptions"
                :key="valueOf(option)"
                type="button"
                :data-index="index"
                role="option"
                :aria-selected="isSelected(option)"
                class="flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-left text-sm transition"
                :class="[
                    isSelected(option)
                        ? 'bg-brand-50 font-semibold text-brand-700'
                        : 'text-neutral-700',
                    index === activeIndex && !isSelected(option) ? 'bg-neutral-50' : '',
                ]"
                @mouseenter="activeIndex = index"
                @click="selectOption(option)"
            >
                <Icon
                    v-if="isSelected(option)"
                    name="check"
                    size="sm"
                    class="shrink-0 text-brand-600"
                />
                <span class="truncate">{{ labelOf(option) }}</span>
            </button>

            <button
                v-if="canCreate"
                type="button"
                :data-index="filteredOptions.length"
                role="option"
                class="flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-left text-sm text-brand-700 transition"
                :class="activeIndex === filteredOptions.length ? 'bg-brand-50' : ''"
                @mouseenter="activeIndex = filteredOptions.length"
                @click="createFromQuery"
            >
                <Icon name="plus" size="sm" class="shrink-0 text-brand-600" />
                <span class="truncate">{{ t('common.labels.create_named', { name: query.trim() }) }}</span>
            </button>

            <div
                v-if="!filteredOptions.length && !canCreate"
                class="px-2.5 py-1.5 text-sm text-neutral-400"
            >
                {{ t('common.labels.no_results') }}
            </div>
        </div>
    </div>
</template>
