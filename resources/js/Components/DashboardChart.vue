<template>
    <div class="bg-surface rounded-xl shadow-sm border border-theme p-4 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-surface">{{ title }}</h3>
            <div class="flex space-x-2">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    @click="handleTabClick(tab.key)"
                    :class="[
                        chartActiveTab === tab.key
                            ? 'bg-primary text-surface opacity-90'
                            : 'chart-tab-inactive',
                        'px-3 py-1 rounded-full text-xs font-medium transition-colors'
                    ]"
                >
                    {{ tab.label }}
                </button>
            </div>
        </div>
        <div class="h-48 sm:h-64">
            <canvas ref="chartCanvas"></canvas>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from 'vue'
import {
    Chart,
    CategoryScale,
    LinearScale,
    BarElement,
    LineElement,
    PointElement,
    ArcElement,
    Title,
    Tooltip,
    Legend,
    BarController,
    LineController,
} from 'chart.js'

// Registrar componentes do Chart.js
Chart.register(
    CategoryScale,
    LinearScale,
    BarElement,
    LineElement,
    PointElement,
    ArcElement,
    Title,
    Tooltip,
    Legend,
    BarController,
    LineController
)

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    type: {
        type: String,
        default: 'bar', // bar, line, doughnut
    },
    data: {
        type: Object,
        required: true,
    },
    tabs: {
        type: Array,
        default: () => [],
    },
    dataKey: {
        type: String,
        required: true,
    },
    activeTab: {
        type: String,
        default: null, // null = usar estado interno
    },
})

const emit = defineEmits(['update:activeTab'])

const chartCanvas = ref(null)
const chartInstance = ref(null)
const isCreatingChart = ref(false)
const lastDataHash = ref(null)

// Inicializar aba interna com valor padrão seguro
const getDefaultTab = () => {
    return props.tabs.length > 0 ? props.tabs[0].key : 'default'
}

const internalActiveTab = ref(getDefaultTab())

// Usar prop ou estado interno - garantir que sempre retorne um valor válido
const chartActiveTab = computed({
    get() {
        if (props.activeTab !== null && props.activeTab !== undefined) {
            return props.activeTab
        }
        return internalActiveTab.value || getDefaultTab()
    },
    set(value) {
        internalActiveTab.value = value
    }
})

// Função para criar hash dos dados (para comparação eficiente)
const createDataHash = (data) => {
    if (!data || !data.labels || !data.datasets) return null
    return JSON.stringify({
        labels: data.labels,
        datasets: data.datasets.map(d => ({
            label: d.label,
            data: d.data
        }))
    })
}

// Obter dados atuais do gráfico (reativo - não passar direto ao Chart.js)
const getCurrentChartData = () => {
    if (props.tabs.length > 0) {
        return props.data[chartActiveTab.value]?.[props.dataKey] || props.data[props.dataKey]
    }
    return props.data.individual?.[props.dataKey] || props.data[props.dataKey]
}

/** Retorna cópia simples dos dados (sem Proxy) para o Chart.js não entrar em loop com reatividade */
const getPlainChartData = () => {
    const raw = getCurrentChartData()
    if (!raw || !raw.labels || !raw.datasets) return null
    try {
        return {
            labels: JSON.parse(JSON.stringify(raw.labels)),
            datasets: JSON.parse(JSON.stringify(raw.datasets)),
        }
    } catch {
        return null
    }
}

// Função para lidar com clique na aba
const handleTabClick = (tabKey) => {
    if (props.activeTab !== null) {
        // Se prop activeTab foi fornecida, emitir evento para atualizar no pai
        emit('update:activeTab', tabKey)
    } else {
        // Caso contrário, usar estado interno
        internalActiveTab.value = tabKey
    }
}

// Tentar atualizar gráfico existente (sempre com dados plain para evitar Proxy/Chart.js)
const tryUpdateChart = () => {
    if (!chartInstance.value) return false

    const plainData = getPlainChartData()
    if (!plainData) return false

    try {
        chartInstance.value.data.labels = plainData.labels
        chartInstance.value.data.datasets = plainData.datasets
        chartInstance.value.update('none')
        return true
    } catch {
        return false
    }
}

const createChart = () => {
    // Evitar criação simultânea de gráficos
    if (isCreatingChart.value) {
        return
    }

    // Verificar se o canvas existe e está montado
    if (!chartCanvas.value) {
        return
    }

    // Verificar se o canvas ainda está no DOM
    if (!chartCanvas.value.parentElement) {
        return
    }

    const plainData = getPlainChartData()
    if (!plainData) return

    const dataHash = createDataHash(plainData)
    
    // Se os dados não mudaram e o gráfico existe, tentar apenas atualizar
    if (chartInstance.value && dataHash === lastDataHash.value) {
        if (tryUpdateChart()) {
            return
        }
    }

    isCreatingChart.value = true
    lastDataHash.value = dataHash

    // Destruir instância anterior se existir
    if (chartInstance.value) {
        try {
            chartInstance.value.destroy()
        } catch (e) {
            // Ignorar erros ao destruir (pode já estar destruído)
        }
        chartInstance.value = null
    }

    // Aguardar um frame para garantir que o DOM está pronto
    requestAnimationFrame(() => {
        try {
            if (!chartCanvas.value || !chartCanvas.value.parentElement) {
                isCreatingChart.value = false
                return
            }

            const ctx = chartCanvas.value.getContext('2d')
            if (!ctx) {
                isCreatingChart.value = false
                return
            }

            const config = {
                type: props.type,
                data: {
                    labels: plainData.labels,
                    datasets: plainData.datasets,
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 0 // Desabilitar animação para evitar problemas de timing
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.dataset.label || ''
                                    const value = context.parsed.y || context.parsed
                                    return `${label}: R$ ${value.toLocaleString('pt-BR', { minimumFractionDigits: 2 })}`
                                }
                            }
                        }
                    },
                    scales: props.type !== 'doughnut' ? {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'R$ ' + value.toLocaleString('pt-BR', { minimumFractionDigits: 2 })
                                }
                            }
                        }
                    } : {}
                }
            }

            chartInstance.value = new Chart(ctx, config)
        } catch (error) {
            console.error('Erro ao criar gráfico:', error)
        } finally {
            isCreatingChart.value = false
        }
    })
}

// Observar mudanças na aba ativa (prop ou interna)
watch(chartActiveTab, () => {
    nextTick(() => {
        // Tentar atualizar primeiro, se falhar recriar
        if (!tryUpdateChart()) {
            setTimeout(() => {
                createChart()
            }, 50)
        }
    })
}, { immediate: false })

// Observar mudanças nos dados via hash (evita deep watch em objeto reativo)
const chartDataHash = computed(() => createDataHash(getCurrentChartData()))
watch(chartDataHash, () => {
    nextTick(() => {
        if (!tryUpdateChart()) {
            setTimeout(() => createChart(), 50)
        }
    })
}, { immediate: false })

onMounted(() => {
    // Aguardar um pouco mais para garantir que o DOM está completamente montado
    nextTick(() => {
        setTimeout(() => {
            createChart()
        }, 100)
    })
})

onUnmounted(() => {
    if (chartInstance.value) {
        chartInstance.value.destroy()
    }
})
</script>
