<template>
    <div class="min-h-screen flex flex-col sm:justify-center items-center px-4 py-6 bg-background">
        <div>
            <slot name="logo" />
        </div>

        <div class="w-full sm:max-w-md mt-6 px-6 py-6 jetstream-card panel overflow-hidden">
            <slot />
        </div>
    </div>
</template>
