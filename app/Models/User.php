<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'partner_id',
        'notification_preferences',
        'theme_preference',
        'monthly_budget',
        'auto_approve_limit',
        'auto_approve_amount',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_preferences' => 'array',
            'monthly_budget' => 'decimal:2',
            'auto_approve_amount' => 'decimal:2',
            'auto_approve_limit' => 'boolean',
        ];
    }

    /**
     * Relacionamento com Partner (outro usuário do casal)
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_id');
    }

    /**
     * Relacionamento inverso com Partner
     */
    public function partnerOf(): HasMany
    {
        return $this->hasMany(User::class, 'partner_id');
    }

    /**
     * Relacionamento com Transactions criadas pelo usuário
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Relacionamento com Transactions aprovadas pelo usuário
     */
    public function approvedTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'approved_by');
    }

    /**
     * Relacionamento com FinancialGoals
     */
    public function financialGoals(): HasMany
    {
        return $this->hasMany(FinancialGoal::class);
    }

    /**
     * Relacionamento com Categories personalizadas
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * Relacionamento com AuditLogs
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Scope para usuários com parceiro
     */
    public function scopeWithPartner($query)
    {
        return $query->whereNotNull('partner_id');
    }

    /**
     * Scope para usuários sem parceiro
     */
    public function scopeWithoutPartner($query)
    {
        return $query->whereNull('partner_id');
    }

    /**
     * Verifica se o usuário tem um parceiro
     */
    public function hasPartner(): bool
    {
        return !is_null($this->partner_id);
    }

    /**
     * Obtém o parceiro do usuário
     */
    public function getPartner(): ?User
    {
        return $this->partner;
    }

    /**
     * Verifica se pode aprovar automaticamente uma transação
     */
    public function canAutoApprove($amount): bool
    {
        return $this->auto_approve_limit && 
               $this->auto_approve_amount && 
               $amount <= $this->auto_approve_amount;
    }
}
