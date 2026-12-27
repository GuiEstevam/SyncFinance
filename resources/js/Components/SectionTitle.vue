<template>
    <div class="md:col-span-1 flex justify-between">
        <div class="px-4 sm:px-0">
            <h2 class="text-lg font-semibold text-surface">
                <slot name="title" />
            </h2>

            <p class="mt-1 text-sm text-secondary">
                <slot name="description" />
            </p>
        </div>

        <div class="px-4 sm:px-0">
            <slot name="aside" />
        </div>
    </div>
</template>
