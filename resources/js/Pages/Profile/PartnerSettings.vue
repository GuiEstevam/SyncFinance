<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    user: Object,
    partner: Object,
    hasPartner: Boolean,
});

// Estado para busca de usuário
const searchEmail = ref('');
const searchResult = ref(null);
const searchLoading = ref(false);
const searchError = ref('');

// Formulário para vincular parceiro
const linkForm = useForm({
    partner_id: null,
});

// Formulário para configurações de auto-aprovação
const autoApproveForm = useForm({
    auto_approve_limit: props.user.auto_approve_limit || false,
    auto_approve_amount: props.user.auto_approve_amount || 0,
});

// Formulário para desvincular parceiro
const unlinkForm = useForm({});

// Buscar usuário por email
const searchUser = async () => {
    if (!searchEmail.value) return;
    
    searchLoading.value = true;
    searchError.value = '';
    searchResult.value = null;
    linkForm.clearErrors();

    try {
        // O axios envia o cookie XSRF-TOKEN e pede JSON
        const { data } = await window.axios.post(route('partner.search'), { email: searchEmail.value });
        searchResult.value = data.user;
    } catch ({ response }) {
        if (!response) {
            searchError.value = 'Erro de conexão. Tente novamente.';
        } else if ([401, 419].includes(response.status)) {
            searchError.value = 'Sua sessão expirou. Atualize a página e tente novamente.';
        } else {
            searchError.value = response.data?.error || response.data?.errors?.email?.[0] || 'Erro ao buscar usuário';
        }
    } finally {
        searchLoading.value = false;
    }
};

// Vincular parceiro
const linkPartner = (userId) => {
    linkForm.partner_id = userId;
    linkForm.post(route('partner.link'), {
        onSuccess: () => {
            searchResult.value = null;
            searchEmail.value = '';
            window.showToast('Parceiro vinculado com sucesso!', 'success');
        }
    });
};

// Desvincular parceiro
const showUnlinkModal = ref(false);

const unlinkPartner = () => {
    showUnlinkModal.value = true;
};

const confirmUnlink = () => {
    unlinkForm.delete(route('partner.unlink'), {
        onSuccess: () => {
            window.showToast('Parceiro desvinculado com sucesso', 'success');
        },
        onError: (errors) => {
            if (errors.http_error) return; // app.js já avisou
            window.showToast(errors.partner || 'Erro ao desvincular parceiro', 'error');
        }
    });
    showUnlinkModal.value = false;
};

// Salvar configurações de auto-aprovação
const saveAutoApproveSettings = () => {
    autoApproveForm.patch(route('partner.auto-approve-settings'));
};
</script>

<template>
    <Head title="Configurações de Parceiro" />

    <AppLayout title="Configurações de Parceiro">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Configurações de Parceiro
            </h2>
        </template>

        <div class="py-8">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
                
                <!-- Status do Parceiro -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Status do Parceiro</h3>
                    
                    <div v-if="hasPartner && partner" class="flex items-center justify-between p-4 bg-green-50 rounded-lg">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium text-gray-900">{{ partner.name }}</p>
                            </div>
                        </div>
                        <button 
                            @click="unlinkPartner"
                            class="px-4 py-2 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition-colors"
                        >
                            Desvincular
                        </button>
                    </div>

                    <div v-else class="text-center py-8">
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                            </svg>
                        </div>
                        <p class="text-gray-500">Você ainda não possui um parceiro vinculado</p>
                    </div>
                </div>

                <!-- Buscar e Vincular Parceiro -->
                <div v-if="!hasPartner" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Vincular Parceiro</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Buscar usuário por email
                            </label>
                            <div class="flex space-x-2">
                                <input
                                    v-model="searchEmail"
                                    type="email"
                                    placeholder="Digite o email do seu parceiro"
                                    class="flex-1 rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                />
                                <button
                                    @click="searchUser"
                                    :disabled="searchLoading || !searchEmail"
                                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <span v-if="searchLoading">Buscando...</span>
                                    <span v-else>Buscar</span>
                                </button>
                            </div>
                        </div>

                        <!-- Resultado da busca -->
                        <div v-if="searchResult" class="p-4 bg-blue-50 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-medium text-gray-900">{{ searchResult.name }}</p>
                                    <p class="text-sm text-gray-500">{{ searchResult.email }}</p>
                                </div>
                                <button
                                    @click="linkPartner(searchResult.id)"
                                    :disabled="linkForm.processing"
                                    class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 disabled:opacity-50"
                                >
                                    <span v-if="linkForm.processing">Vinculando...</span>
                                    <span v-else>Vincular</span>
                                </button>
                            </div>
                            <InputError class="mt-2" :message="linkForm.errors.partner_id" />
                        </div>

                        <!-- Erro na busca -->
                        <div v-if="searchError" class="p-4 bg-red-50 border border-red-200 rounded-lg">
                            <p class="text-red-700">{{ searchError }}</p>
                        </div>
                    </div>
                </div>

                <!-- Configurações de Auto-Aprovação -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Configurações de Auto-Aprovação</h3>
                    
                    <div class="space-y-4">
                        <div class="flex items-center space-x-3">
                            <input
                                v-model="autoApproveForm.auto_approve_limit"
                                type="checkbox"
                                id="auto_approve_limit"
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                            />
                            <label for="auto_approve_limit" class="text-sm font-medium text-gray-700">
                                Ativar limite de auto-aprovação
                            </label>
                        </div>

                        <div v-if="autoApproveForm.auto_approve_limit">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Valor máximo para auto-aprovação (R$)
                            </label>
                            <input
                                v-model="autoApproveForm.auto_approve_amount"
                                type="number"
                                step="0.01"
                                min="0"
                                max="10000"
                                placeholder="Ex: 50.00"
                                class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                            />
                            <p class="text-xs text-gray-500 mt-1">
                                Transações até este valor serão aprovadas automaticamente
                            </p>
                        </div>

                        <button
                            @click="saveAutoApproveSettings"
                            :disabled="autoApproveForm.processing"
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50"
                        >
                            <span v-if="autoApproveForm.processing">Salvando...</span>
                            <span v-else>Salvar Configurações</span>
                        </button>
                    </div>
                </div>

                <!-- Informações sobre o Sistema -->
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-blue-900 mb-2">Como funciona o sistema de aprovação?</h3>
                    <div class="text-sm text-blue-800 space-y-2">
                        <p>• <strong>Auto-aprovação:</strong> Transações até o limite configurado são aprovadas automaticamente</p>
                        <p>• <strong>Aprovação manual:</strong> Transações acima do limite precisam da aprovação do seu parceiro</p>
                        <p>• <strong>Transparência:</strong> Ambos os parceiros podem ver todas as transações</p>
                        <p>• <strong>Controle:</strong> Apenas transações aprovadas afetam o saldo real</p>
                    </div>
                </div>

            </div>
        </div>

        <!-- Modal de Confirmação de Desvinculação -->
        <ConfirmationModal :show="showUnlinkModal" @close="showUnlinkModal = false">
            <template #title>
                Desvincular Parceiro
            </template>
            <template #content>
                Tem certeza que deseja desvincular seu parceiro? Esta ação não pode ser desfeita.
            </template>
            <template #footer>
                <button
                    type="button"
                    class="px-4 py-2 bg-gray-300 text-gray-800 rounded-lg hover:bg-gray-400 mr-3"
                    @click="showUnlinkModal = false"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700"
                    @click="confirmUnlink"
                >
                    Desvincular
                </button>
            </template>
        </ConfirmationModal>
    </AppLayout>
</template>
