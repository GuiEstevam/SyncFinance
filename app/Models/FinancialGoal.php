<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialGoal extends Model
{
    protected $fillable = [
        'name',
        'description',
        'target_amount',
        'current_amount',
        'target_date',
        'status',
        'priority',
        'color',
        'icon',
        'user_id',
        'contributions',
    ];

    protected $casts = [
        'target_amount' => 'decimal:2',
        'current_amount' => 'decimal:2',
        'target_date' => 'date:Y-m-d',
        'contributions' => 'array',
    ];

    /**
     * Relacionamento com User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relacionamento com AuditLogs
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'model_id')->where('model_type', self::class);
    }

    /**
     * Scope para metas por status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope para metas ativas
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope para metas por prioridade
     */
    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Scope para metas por usuário
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope para metas próximas do prazo
     */
    public function scopeUpcoming($query, $days = 30)
    {
        return $query->where('target_date', '<=', now()->addDays($days))
            ->where('status', 'active');
    }

    /**
     * Scope para metas concluídas
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Calcula o progresso da meta em porcentagem
     */
    public function getProgressPercentageAttribute(): float
    {
        if ($this->target_amount <= 0) {
            return 0;
        }

        return min(100, ($this->current_amount / $this->target_amount) * 100);
    }

    /**
     * Calcula o valor restante para atingir a meta
     */
    public function getRemainingAmountAttribute(): float
    {
        return max(0, $this->target_amount - $this->current_amount);
    }

    /**
     * Verifica se a meta está próxima do prazo
     */
    public function isUpcoming($days = 30): bool
    {
        return $this->target_date && $this->target_date <= now()->addDays($days);
    }

    /**
     * Dias até o prazo: 0 é hoje, negativo já venceu, null sem prazo
     */
    public function daysLeft(): ?int
    {
        return $this->target_date ? (int) today()->diffInDays($this->target_date, false) : null;
    }

    /**
     * Verifica se o prazo passou sem a meta ser atingida
     */
    public function isOverdue(): bool
    {
        return $this->target_date && $this->target_date->lt(today()) && ! $this->isAchieved();
    }

    /**
     * Verifica se a meta foi atingida
     */
    public function isAchieved(): bool
    {
        return $this->current_amount >= $this->target_amount;
    }

    /**
     * Adiciona uma contribuição à meta
     */
    public function addContribution($amount, $description = null, $userId = null): bool
    {
        $contributions = $this->contributions ?? [];
        $contributions[] = [
            'amount' => $amount,
            'description' => $description,
            'date' => now()->toDateString(),
            'created_by' => $userId ?? auth()->id(),
            'created_at' => now()->toDateTimeString(),
        ];

        return $this->update([
            'current_amount' => $this->current_amount + $amount,
            'contributions' => $contributions,
        ]);
    }

    /**
     * Marca a meta como concluída
     */
    public function markAsCompleted(): bool
    {
        return $this->update(['status' => 'completed']);
    }

    /**
     * Pausa a meta
     */
    public function pause(): bool
    {
        return $this->update(['status' => 'paused']);
    }

    /**
     * Cancela a meta
     */
    public function cancel(): bool
    {
        return $this->update(['status' => 'cancelled']);
    }
}
