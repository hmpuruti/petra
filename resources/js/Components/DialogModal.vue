<script setup>
import Modal from './Modal.vue';

const emit = defineEmits(['close']);

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: '2xl',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
});

const close = () => {
    emit('close');
};
</script>

<template>
    <Modal
        :show="show"
        :max-width="maxWidth"
        :closeable="closeable"
        @close="close"
    >
        <div class="px-6 py-4">
            <div class="text-[15.5px] font-bold text-neutral-900">
                <slot name="title" />
            </div>

            <div class="mt-3 text-[13px] leading-relaxed text-neutral-500">
                <slot name="content" />
            </div>
        </div>

        <div class="flex flex-row justify-end gap-2.5 border-t border-neutral-100 bg-neutral-25 px-6 py-4 text-end">
            <slot name="footer" />
        </div>
    </Modal>
</template>
