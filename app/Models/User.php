<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;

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
     * Sem foto, a tela mostra a inicial do nome. O padrão do Jetstream enviaria as iniciais
     * da pessoa para um site externo (ui-avatars.com).
     */
    protected function defaultProfilePhotoUrl(): string
    {
        return '';
    }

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
     * Relacionamento com Transactions criadas pelo usuário
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'created_by');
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
     * Relacionamento com Notifications (notificações do usuário)
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Verifica se o usuário tem um parceiro
     */
    public function hasPartner(): bool
    {
        return ! is_null($this->partner_id);
    }

    /**
     * Ids de quem compartilha os dados: a própria pessoa e o parceiro, se houver
     *
     * @return array<int>
     */
    public function coupleIds(): array
    {
        return array_values(array_filter([$this->id, $this->partner_id]));
    }

    /**
     * Bloqueia os usuários sempre em ordem de id, para evitar deadlock (usar dentro de transação)
     *
     * @param  array<int|null>  $ids
     * @return Collection<int, self> indexada pelo id
     */
    public static function lockInOrder(array $ids): Collection
    {
        return self::whereKey(array_filter($ids))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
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
