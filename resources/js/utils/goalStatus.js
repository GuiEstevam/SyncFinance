import { deadlineText } from '@/utils/goalDeadline';

/**
 * Percentual guardado, de 0 a 100. Arredonda para baixo: 100 só quando a meta foi atingida.
 * A conta é em centavos inteiros: em ponto flutuante, 570 de 1000 daria 56%.
 */
export const goalPercentage = (goal) => {
    const target = Math.round(Number(goal.target_amount) * 100);
    if (target <= 0) return 0;
    if (goal.progress?.achieved) return 100;
    const current = Math.round(Number(goal.current_amount) * 100);
    return Math.min(100, Math.floor((current * 100) / target));
};

// Cada situação tem texto e ícone próprios, para não depender só da cor
const STATUS = {
    active: { text: 'Ativa', icon: 'play-circle-outline', class: 'badge-success' },
    paused: { text: 'Pausada', icon: 'pause-circle-outline', class: 'badge-warning' },
    completed: { text: 'Concluída', icon: 'checkmark-circle-outline', class: 'badge-info' },
    cancelled: { text: 'Cancelada', icon: 'close-circle-outline', class: 'badge-inactive' },
};

const PRIORITY = { high: 'Prioridade alta', medium: 'Prioridade média', low: 'Prioridade baixa' };

export const priorityText = (priority) => PRIORITY[priority] || PRIORITY.medium;

/** Meta em andamento: pode ser editada e excluída. A pausada também, ou não haveria como reativá-la. */
export const isGoalOpen = (goal) => goal.status === 'active' || goal.status === 'paused';

/** Etiquetas da meta: situação, se foi atingida e o prazo quando pede atenção. */
export const goalBadges = (goal) => {
    const badges = [{ key: 'status', ...(STATUS[goal.status] || STATUS.active) }];
    const { achieved, overdue, upcoming, days_left: daysLeft } = goal.progress || {};

    if (achieved && goal.status !== 'completed') {
        badges.push({ key: 'achieved', text: 'Atingida', icon: 'trophy-outline', class: 'badge-success' });
    } else if (isGoalOpen(goal) && !achieved && (overdue || upcoming)) {
        const deadline = deadlineText(daysLeft);
        badges.push({
            key: 'deadline',
            text: deadline.charAt(0).toUpperCase() + deadline.slice(1),
            icon: overdue ? 'alert-circle-outline' : 'time-outline',
            class: overdue ? 'badge-error' : 'badge-info',
        });
    }

    return badges;
};
