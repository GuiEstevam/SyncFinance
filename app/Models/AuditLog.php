<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    protected $fillable = [
        'action',
        'model_type',
        'model_id',
        'old_values',
        'new_values',
        'user_id',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * Relacionamento com User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relacionamento polimórfico com o modelo auditado
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo('model');
    }

    /**
     * Scope para logs por ação
     */
    public function scopeByAction($query, $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope para logs por modelo
     */
    public function scopeByModel($query, $modelType, $modelId = null)
    {
        $query = $query->where('model_type', $modelType);
        
        if ($modelId) {
            $query->where('model_id', $modelId);
        }
        
        return $query;
    }

    /**
     * Scope para logs por usuário
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope para logs por período
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Scope para logs recentes
     */
    public function scopeRecent($query, $days = 7)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Cria um log de auditoria
     */
    public static function createLog(
        string $action,
        string $modelType,
        int $modelId,
        array $oldValues = null,
        array $newValues = null,
        int $userId = null,
        string $ipAddress = null,
        string $userAgent = null
    ): self {
        return self::create([
            'action' => $action,
            'model_type' => $modelType,
            'model_id' => $modelId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'user_id' => $userId,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }

    /**
     * Obtém o nome do modelo de forma legível
     */
    public function getModelNameAttribute(): string
    {
        return match ($this->model_type) {
            Transaction::class => 'Transação',
            FinancialGoal::class => 'Meta Financeira',
            Category::class => 'Categoria',
            User::class => 'Usuário',
            default => $this->model_type,
        };
    }

    /**
     * Obtém a ação de forma legível
     */
    public function getActionNameAttribute(): string
    {
        return match ($this->action) {
            'create' => 'Criado',
            'update' => 'Atualizado',
            'delete' => 'Excluído',
            'approve' => 'Aprovado',
            'reject' => 'Rejeitado',
            'pause' => 'Pausado',
            'resume' => 'Retomado',
            'complete' => 'Concluído',
            'cancel' => 'Cancelado',
            default => $this->action,
        };
    }
}
