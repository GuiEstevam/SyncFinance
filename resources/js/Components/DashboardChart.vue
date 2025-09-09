<template>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-900">{{ title }}</h3>
            <div class="flex space-x-2">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    @click="activeTab = tab.key"
                    :class="[
                        activeTab === tab.key
                            ? 'bg-blue-100 text-blue-700'
                            : 'bg-gray-100 text-gray-600 hover:bg-gray-200',
                        'px-3 py-1 rounded-full text-xs font-medium transition-colors'
                    ]"
                >
                    {{ tab.label }}
                </button>
            </div>
        </div>
        <div class="h-64">
            <canvas ref="chartCanvas"></canvas>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, watch, nextTick } from 'vue'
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
})

const chartCanvas = ref(null)
const chartInstance = ref(null)
const activeTab = ref(props.tabs.length > 0 ? props.tabs[0].key : 'default')

const createChart = () => {
    if (!chartCanvas.value) return

    // Destruir instância anterior se existir
    if (chartInstance.value) {
        chartInstance.value.destroy()
        chartInstance.value = null
    }

    const ctx = chartCanvas.value.getContext('2d')
    
    // Obter dados da aba ativa ou dados individuais
    const currentData = props.tabs.length > 0 
        ? props.data[activeTab.value]?.[props.dataKey] || props.data[props.dataKey]
        : props.data.individual?.[props.dataKey] || props.data[props.dataKey]

    const config = {
        type: props.type,
        data: {
            labels: currentData?.labels || [],
            datasets: currentData?.datasets || [],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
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
}

// Observar mudanças nas abas
watch(activeTab, () => {
    nextTick(() => {
        createChart()
    })
})

// Observar mudanças nos dados
watch(() => props.data, () => {
    nextTick(() => {
        createChart()
    })
}, { deep: true })

onMounted(() => {
    nextTick(() => {
        createChart()
    })
})

onUnmounted(() => {
    if (chartInstance.value) {
        chartInstance.value.destroy()
    }
})
</script>
