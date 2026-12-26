/**
 * Prazo de uma meta em palavras, a partir de `progress.days_left` (negativo = vencida).
 * @param {number} daysLeft
 * @returns {string} ex.: "venceu há 3 dias", "vence hoje", "vence em 12 dias"
 */
export const deadlineText = (daysLeft) => {
    if (daysLeft < -1) return `venceu há ${-daysLeft} dias`;
    if (daysLeft === -1) return 'venceu ontem';
    if (daysLeft === 0) return 'vence hoje';
    if (daysLeft === 1) return 'vence amanhã';
    return `vence em ${daysLeft} dias`;
};

/** Avisa sobre metas vencidas ou perto do prazo que ainda não foram atingidas. */
export const notifyGoalDeadlines = (goals) => {
    (goals || []).forEach(({ name, progress }) => {
        if (progress?.achieved || !(progress?.overdue || progress?.upcoming)) return;
        window.showToast(
            `A meta "${name}" ${deadlineText(progress.days_left)}.`,
            progress.days_left <= 7 ? 'warning' : 'info',
            8000
        );
    });
};
