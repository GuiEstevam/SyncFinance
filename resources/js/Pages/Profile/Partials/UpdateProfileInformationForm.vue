<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    user: Object,
});

const form = useForm({
    _method: 'PUT',
    name: props.user.name,
    email: props.user.email,
    photo: null,
});

const verificationLinkSent = ref(false);
const sendingVerification = ref(false);
const removingPhoto = ref(false);
const photoPreview = ref(null);
const photoInput = ref(null);

const updateProfileInformation = () => {
    if (form.processing) return;

    if (photoInput.value) {
        form.photo = photoInput.value.files[0];
    }

    form.post(route('user-profile-information.update'), {
        errorBag: 'updateProfileInformation',
        preserveScroll: true,
        onSuccess: () => clearPhotoFileInput(),
    });
};

const sendEmailVerification = () => {
    verificationLinkSent.value = false;
    sendingVerification.value = true;

    router.post(route('verification.send'), {}, {
        preserveScroll: true,
        onSuccess: () => {
            verificationLinkSent.value = true;
        },
        onFinish: () => {
            sendingVerification.value = false;
        },
    });
};

const selectNewPhoto = () => {
    photoInput.value.click();
};

const updatePhotoPreview = () => {
    const photo = photoInput.value.files[0];

    if (! photo) return;

    const reader = new FileReader();

    reader.onload = (e) => {
        photoPreview.value = e.target.result;
    };

    reader.readAsDataURL(photo);
};

const deletePhoto = () => {
    removingPhoto.value = true;

    router.delete(route('current-user-photo.destroy'), {
        preserveScroll: true,
        onSuccess: () => {
            photoPreview.value = null;
            clearPhotoFileInput();
        },
        onFinish: () => {
            removingPhoto.value = false;
        },
    });
};

const clearPhotoFileInput = () => {
    if (photoInput.value?.value) {
        photoInput.value.value = null;
    }
};
</script>

<template>
    <FormSection @submitted="updateProfileInformation">
        <template #title>
            Seus dados
        </template>

        <template #description>
            Atualize seu nome e seu e-mail.
        </template>

        <template #form>
            <div v-if="$page.props.jetstream.managesProfilePhotos" class="col-span-6">
                <input
                    id="photo"
                    ref="photoInput"
                    type="file"
                    accept="image/png,image/jpeg"
                    class="hidden"
                    @change="updatePhotoPreview"
                >

                <InputLabel for="photo" value="Foto" />

                <div v-show="! photoPreview" class="mt-2">
                    <img v-if="user.profile_photo_url" :src="user.profile_photo_url" :alt="`Foto de ${user.name}`" class="rounded-full size-20 object-cover">
                </div>

                <div v-show="photoPreview" class="mt-2">
                    <span
                        role="img"
                        aria-label="Prévia da nova foto"
                        class="block rounded-full size-20 bg-cover bg-no-repeat bg-center"
                        :style="'background-image: url(\'' + photoPreview + '\');'"
                    />
                </div>

                <div class="mt-2 flex flex-wrap gap-2">
                    <SecondaryButton type="button" @click.prevent="selectNewPhoto">
                        Escolher outra foto
                    </SecondaryButton>

                    <SecondaryButton
                        v-if="user.profile_photo_path"
                        type="button"
                        :disabled="removingPhoto"
                        @click.prevent="deletePhoto"
                    >
                        {{ removingPhoto ? 'Removendo...' : 'Remover foto' }}
                    </SecondaryButton>
                </div>

                <InputError :message="form.errors.photo" class="mt-2" />
            </div>

            <div class="col-span-6 sm:col-span-3">
                <InputLabel for="name" value="Nome" />
                <TextInput
                    id="name"
                    v-model="form.name"
                    type="text"
                    class="mt-1 block w-full"
                    required
                    autocomplete="name"
                />
                <InputError :message="form.errors.name" class="mt-2" />
            </div>

            <div class="col-span-6 sm:col-span-3">
                <InputLabel for="email" value="E-mail" />
                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full"
                    required
                    autocomplete="email"
                />
                <InputError :message="form.errors.email" class="mt-2" />

                <div v-if="$page.props.jetstream.hasEmailVerification && user.email_verified_at === null">
                    <p class="text-sm mt-2 text-secondary">
                        Seu e-mail ainda não foi confirmado.

                        <button
                            type="button"
                            class="focus-ring underline rounded-md text-surface disabled:opacity-50"
                            :disabled="sendingVerification"
                            @click="sendEmailVerification"
                        >
                            Reenviar o e-mail de confirmação
                        </button>
                    </p>

                    <p v-if="verificationLinkSent" role="status" class="mt-2 font-medium text-sm text-success">
                        Enviamos um novo link de confirmação para o seu e-mail.
                    </p>
                </div>
            </div>
        </template>

        <template #actions>
            <ActionMessage :on="form.recentlySuccessful" class="me-3">
                Salvo.
            </ActionMessage>

            <PrimaryButton :disabled="form.processing">
                {{ form.processing ? 'Salvando...' : 'Salvar' }}
            </PrimaryButton>
        </template>
    </FormSection>
</template>
