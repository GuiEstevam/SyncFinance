<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaction extends Model
{
    use HasFactory;
    protected $fillable = [
        'amount',
        'description',
        'notes',
        'date',
        'type',
        'status',
        'created_by',
        'category_id',
        'approved_by',
        'approved_at',
        'auto_approved',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'date' => 'date:Y-m-d',
        'approved_at' => 'datetime',
    ];

    /**
     * Relacionamento com User (criador da transação)
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relacionamento com Category
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Relacionamento com User (aprovador da transação)
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Relacionamento com AuditLogs
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'model_id')->where('model_type', self::class);
    }

    /**
     * Relacionamento com TransactionComments
     */
    public function comments(): HasMany
    {
        return $this->hasMany(TransactionComment::class)->orderBy('created_at', 'asc');
    }

    /**
     * Scope para transações por status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope para transações por tipo
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope para transações por usuário
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('created_by', $userId);
    }

    /**
     * Scope para transações por período
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Scope para transações pendentes de aprovação
     */
    public function scopePendingApproval($query)
    {
        return $query->where('status', 'pending')->where('approval_required', true);
    }

    /**
     * Scope para transações aprovadas
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Verifica se a transação precisa de aprovação
     */
    public function needsApproval(): bool
    {
        return $this->approval_required && $this->status === 'pending';
    }

    /**
     * Aprova a transação
     */
    public function approve($userId): bool
    {
        return $this->update([
            'status' => 'approved',
            'approved_by' => $userId,
            'approved_at' => now(),
        ]);
    }

    /**
     * Rejeita a transação
     */
    public function reject($userId): bool
    {
        return $this->update([
            'status' => 'rejected',
            'approved_by' => $userId,
            'approved_at' => now(),
        ]);
    }
}
