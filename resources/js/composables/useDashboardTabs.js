/**
 * Composable para gerenciar estado das abas do Dashboard
 * 
 * Gerencia o estado das abas principais (individual/partner/unified)
 * e das abas de transações recentes de forma centralizada.
 */

import { ref } from 'vue'

/**
 * Composable para gerenciar abas do dashboard
 * @param {boolean} hasPartner - Se o usuário tem parceiro
 * @returns {Object} Objeto com estado e funções das abas
 */
export function useDashboardTabs(hasPartner = false) {
    // Estado das abas principais (para cards e gráficos)
    const activeTab = ref('individual')
    
    // Estado das abas de transações recentes (independente)
    const activeRecentTab = ref('individual')
    
    /**
     * Define a aba ativa principal
     * @param {string} tab - 'individual', 'partner' ou 'unified'
     */
    const setActiveTab = (tab) => {
        if (['individual', 'partner', 'unified'].includes(tab)) {
            activeTab.value = tab
        }
    }
    
    /**
     * Define a aba ativa das transações recentes
     * @param {string} tab - 'individual', 'partner' ou 'unified'
     */
    const setActiveRecentTab = (tab) => {
        if (['individual', 'partner', 'unified'].includes(tab)) {
            activeRecentTab.value = tab
        }
    }
    
    return {
        activeTab,
        activeRecentTab,
        setActiveTab,
        setActiveRecentTab,
    }
}
