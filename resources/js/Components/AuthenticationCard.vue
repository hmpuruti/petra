<template>
    <div class="flex min-h-screen flex-col items-center bg-neutral-25 pt-10 sm:justify-center sm:pt-0">
        <div>
            <slot name="logo" />
        </div>

        <div class="mt-8 w-full bg-white px-8 py-8 shadow-raised sm:max-w-md sm:rounded-[13px] sm:border sm:border-neutral-150">
            <slot />
        </div>

        <p class="mt-6 text-xs text-neutral-400">
            Petra Elderly Centre &middot; Donor &amp; Centre Management
        </p>
    </div>
</template>
