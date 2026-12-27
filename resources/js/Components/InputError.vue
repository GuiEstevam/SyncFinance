<script setup>
import { onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';

const props = defineProps({
    message: String,
});

const root = ref(null);
const id = `erro-${useId()}`;
let field = null;

const release = () => {
    if (field?.getAttribute('aria-describedby') === id) {
        field.removeAttribute('aria-invalid');
        field.removeAttribute('aria-describedby');
    }
    field = null;
};

// Associa a mensagem ao campo do mesmo bloco, só quando há exatamente um.
const associate = () => {
    release();
    if (!props.message) return;

    const fields = root.value.parentElement?.querySelectorAll(
        'input:not([type="radio"]):not([type="checkbox"]):not([type="hidden"]), select, textarea',
    );
    if (fields?.length !== 1) return;

    field = fields[0];
    field.setAttribute('aria-invalid', 'true');
    field.setAttribute('aria-describedby', id);
};

onMounted(associate);
watch(() => props.message, associate, { flush: 'post' });
onBeforeUnmount(release);
</script>

<template>
    <div ref="root" v-show="message">
        <p :id="id" class="text-[13px] leading-[18px] font-medium text-error">
            {{ message }}
        </p>
    </div>
</template>
