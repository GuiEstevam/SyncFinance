<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'color',
        'icon',
        'description',
        'is_active',
        'user_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relacionamento com User (categoria personalizada)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relacionamento com Transactions
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Scope para categorias ativas
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope para categorias por tipo
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope para categorias globais (não personalizadas)
     */
    public function scopeGlobal($query)
    {
        return $query->whereNull('user_id');
    }

    /**
     * Scope para categorias personalizadas do usuário
     */
    public function scopePersonal($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope para as categorias que a pessoa pode ver e usar (RN010.5)
     */
    public function scopeAvailableTo($query, User $user)
    {
        return self::restrictToAvailable($query, $user);
    }

    /**
     * Padrão, próprias e do parceiro. Serve também à validação, que usa a consulta sem o modelo.
     */
    public static function restrictToAvailable($query, User $user)
    {
        return $query->where(fn ($owner) => $owner
            ->whereNull('user_id')
            ->orWhereIn('user_id', $user->coupleIds()));
    }

    /**
     * Categorias ativas para escolher numa transação, agrupadas por tipo
     */
    public static function optionsFor(User $user): Collection
    {
        return self::active()
            ->availableTo($user)
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->each(fn (self $category) => $category->setAttribute('partner_name', $category->partnerNameFor($user)))
            ->groupBy('type');
    }

    /**
     * Nome do parceiro quando a categoria é dele; nulo nas padrão e nas próprias
     */
    public function partnerNameFor(User $user): ?string
    {
        return $this->user_id !== null && $this->user_id === $user->partner_id
            ? $user->getPartner()?->name
            : null;
    }
}
