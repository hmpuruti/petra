<template>
    <div class="flex min-h-screen flex-col items-center bg-neutral-100 pt-10 sm:justify-center sm:pt-0">
        <div>
            <slot name="logo" />
        </div>

        <div class="mt-8 w-full bg-white px-8 py-8 shadow-card sm:max-w-md sm:rounded-lg sm:border sm:border-neutral-200">
            <slot />
        </div>

        <p class="mt-6 text-xs text-neutral-400">
            Petra Elderly Centre &middot; Donor &amp; Centre Management
        </p>
    </div>
</template>
