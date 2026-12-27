<template>
    <!-- No desktop a lista não define a altura da linha do grid: acompanha a coluna ao lado e rola -->
    <div class="h-full lg:relative lg:min-h-[20rem]">
        <div
            v-if="events && events.length > 0"
            class="panel focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[var(--primary)] max-h-[24rem] overflow-y-auto lg:absolute lg:inset-0 lg:max-h-none"
            tabindex="0"
            role="region"
            aria-label="Atividades da linha do tempo"
        >
            <ul class="p-4 sm:p-5 space-y-3">
                <li
                    v-for="(event, idx) in events"
                    :key="idx"
                    class="flex gap-3 items-start"
                >
                    <ion-icon
                        :name="event.icon"
                        class="w-5 h-5 mt-0.5 flex-shrink-0"
                        :class="iconColorClass(event.type)"
                        aria-hidden="true"
                    ></ion-icon>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-surface">{{ event.title }}</p>
                        <p class="text-xs text-secondary truncate">{{ event.description }}</p>
                        <p class="text-xs text-secondary mt-0.5">{{ formatDate(event.date) }}</p>
                    </div>
                </li>
            </ul>
        </div>
        <div v-else class="panel empty-state h-full justify-center">
            <ion-icon name="time-outline" aria-hidden="true"></ion-icon>
            <p class="text-sm">Nenhuma atividade recente.</p>
        </div>
    </div>
</template>

<script setup>
import { formatDate } from '@/utils/formatters'

defineProps({
    events: {
        type: Array,
        default: () => [],
    },
})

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
