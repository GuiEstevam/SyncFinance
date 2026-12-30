<script setup>
import { onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';

const props = defineProps({
    message: String,
});

const root = ref(null);
const id = `erro-${useId()}`;
let field = null;

// O campo pode ter outras descrições (ex.: uma dica): só o id deste erro entra e sai.
const describedBy = (element) => element.getAttribute('aria-describedby')?.split(' ').filter(Boolean) ?? [];

const release = () => {
    if (field && describedBy(field).includes(id)) {
        const others = describedBy(field).filter((item) => item !== id);
        field.removeAttribute('aria-invalid');
        if (others.length) field.setAttribute('aria-describedby', others.join(' '));
        else field.removeAttribute('aria-describedby');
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
    field.setAttribute('aria-describedby', [...describedBy(field), id].join(' '));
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
