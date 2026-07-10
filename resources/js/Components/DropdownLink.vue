<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: String,
    as: String,
});
</script>

<template>
    <div>
        <button v-if="as == 'button'" type="submit" class="block w-full rounded-md px-3 py-1.5 text-start text-sm leading-5 text-neutral-700 hover:bg-neutral-50 focus:outline-none focus:bg-neutral-50 transition">
            <slot />
        </button>

        <a v-else-if="as =='a'" :href="href" class="block rounded-md px-3 py-1.5 text-sm leading-5 text-neutral-700 hover:bg-neutral-50 focus:outline-none focus:bg-neutral-50 transition">
            <slot />
        </a>

        <Link v-else :href="href" class="block rounded-md px-3 py-1.5 text-sm leading-5 text-neutral-700 hover:bg-neutral-50 focus:outline-none focus:bg-neutral-50 transition">
            <slot />
        </Link>
    </div>
</template>
