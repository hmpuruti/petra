<script setup>
import { onMounted, ref, watch } from 'vue';

defineOptions({ inheritAttrs: false });

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    decimalPlaces: { type: Number, default: 2 },
    error: { type: Boolean, default: false },
    unstyled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'blur', 'focus']);

const input = ref(null);
const rawValue = ref('');
const displayValue = ref('');

const sanitise = (value) => {
    let clean = String(value ?? '')
        .replace(/,/g, '')
        .replace(/[^\d.]/g, '');

    if (clean === '') {
        return '';
    }

    if (props.decimalPlaces <= 0) {
        clean = clean.replace(/\./g, '');
        return clean.replace(/^0+(?=\d)/, '');
    }

    const dot = clean.indexOf('.');
    const integerPart = (dot === -1 ? clean : clean.slice(0, dot))
        .replace(/\./g, '')
        .replace(/^0+(?=\d)/, '') || '0';

    if (dot === -1) {
        return integerPart;
    }

    const fractionPart = clean
        .slice(dot + 1)
        .replace(/\./g, '')
        .slice(0, props.decimalPlaces);

    return `${integerPart}.${fractionPart}`;
};

const format = (raw) => {
    if (raw === '') {
        return '';
    }

    const [integerPart, fractionPart] = raw.split('.');
    const grouped = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    return raw.includes('.') ? `${grouped}.${fractionPart ?? ''}` : grouped;
};

const syncFromModel = (value) => {
    const next = sanitise(value);

    if (next !== rawValue.value) {
        rawValue.value = next;
        displayValue.value = format(next);
    }
};

const handleInput = (event) => {
    const next = sanitise(event.target.value);
    rawValue.value = next;
    displayValue.value = format(next);
    emit('update:modelValue', next);
};

const handleBlur = (event) => {
    if (rawValue.value.endsWith('.')) {
        rawValue.value = rawValue.value.slice(0, -1);
        displayValue.value = format(rawValue.value);
        emit('update:modelValue', rawValue.value);
    }

    emit('blur', event);
};

watch(() => props.modelValue, syncFromModel, { immediate: true });

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        ref="input"
        v-bind="$attrs"
        type="text"
        :inputmode="decimalPlaces > 0 ? 'decimal' : 'numeric'"
        :value="displayValue"
        :aria-invalid="error || undefined"
        :class="unstyled ? '' : [
            'rounded-lg text-sm text-neutral-900 tabular-nums shadow-[inset_0_1px_2px_rgb(13_21_38/0.03)] placeholder:text-neutral-400 transition focus:outline-none focus:ring-0 disabled:cursor-not-allowed disabled:bg-neutral-50 disabled:text-neutral-400 disabled:shadow-none',
            error
                ? 'border-danger-500 focus:border-danger-500 focus:shadow-ring-danger'
                : 'border-neutral-200 hover:border-neutral-300 focus:border-brand-600 focus:shadow-ring',
        ]"
        @input="handleInput"
        @blur="handleBlur"
        @focus="$emit('focus', $event)"
    >
</template>
