<script setup>
import { computed, ref, watchEffect } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const show = ref(true);
const style = ref('success');
const message = ref('');

watchEffect(() => {
    style.value = page.props.jetstream.flash?.bannerStyle || 'success';
    message.value = page.props.jetstream.flash?.banner || '';
    show.value = true;
});

const danger = computed(() => style.value === 'danger');
</script>

<template>
    <div>
        <div v-if="show && message" :role="danger ? 'alert' : 'status'" :class="danger ? 'bg-error' : 'bg-[var(--success)]'" class="text-[var(--surface)]">
            <div class="max-w-screen-2xl mx-auto flex items-center gap-3 py-2 px-4 sm:px-6 lg:px-8">
                <ion-icon :name="danger ? 'warning-outline' : 'checkmark-circle-outline'" class="w-5 h-5 shrink-0" aria-hidden="true"></ion-icon>

                <p class="flex-1 min-w-0 font-medium text-sm break-words">
                    {{ message }}
                </p>

                <button
                    type="button"
                    class="shrink-0 inline-flex items-center justify-center size-11 rounded-md focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[var(--surface)]"
                    aria-label="Fechar aviso"
                    @click="show = false"
                >
                    <ion-icon name="close-outline" class="w-5 h-5" aria-hidden="true"></ion-icon>
                </button>
            </div>
        </div>
    </div>
</template>
