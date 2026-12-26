<template>
    <div class="dashboard-card">
        <div class="dashboard-card-header">
            <h3 class="text-lg font-semibold text-surface">{{ hasPartner ? 'Histórico de decisões de vocês' : 'Seu histórico' }}</h3>
            <p class="text-sm text-secondary">{{ hasPartner ? 'Atividades recentes de vocês' : 'Suas atividades recentes' }}</p>
        </div>
        <div class="dashboard-card-body">
            <ul v-if="events && events.length > 0" class="space-y-3">
                <li
                    v-for="(event, idx) in events"
                    :key="idx"
                    class="flex gap-3 items-start"
                >
                    <div
                        class="flex-shrink-0 w-9 h-9 rounded-full flex items-center justify-center"
                        :class="iconBgClass(event.type)"
                    >
                        <ion-icon
                            :name="event.icon"
                            class="w-5 h-5"
                            :class="iconColorClass(event.type)"
                            aria-hidden="true"
                        ></ion-icon>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-surface">{{ event.title }}</p>
                        <p class="text-xs text-secondary truncate">{{ event.description }}</p>
                        <p class="text-xs text-secondary mt-0.5">{{ formatDate(event.date) }}</p>
                    </div>
                </li>
            </ul>
            <div v-else class="text-center py-8 text-secondary text-sm">
                <ion-icon name="time-outline" class="w-12 h-12 mx-auto mb-2 opacity-50" aria-hidden="true"></ion-icon>
                <p>Nenhuma atividade recente.</p>
            </div>
        </div>
    </div>
</template>

<script setup>
import { formatDate } from '@/utils/formatters'

const props = defineProps({
    events: {
        type: Array,
        default: () => [],
    },
    hasPartner: {
        type: Boolean,
        default: false,
    },
})

const iconBgClass = (type) => {
    const map = {
        transaction: 'bg-primary/15',
        comment: 'bg-secondary/15',
        contribution: 'bg-success/15',
        goal_completed: 'bg-success/15',
    }
    return map[type] ?? 'bg-theme'
}

const iconColorClass = (type) => {
    const map = {
        transaction: 'text-primary',
        comment: 'text-secondary',
        contribution: 'text-success',
        goal_completed: 'text-success',
    }
    return map[type] ?? 'text-secondary'
}
</script>
