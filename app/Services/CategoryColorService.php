<?php

namespace App\Services;

use App\Models\Category;
use App\Models\User;

/**
 * A cor da categoria é escolhida pelo app: ajuda a achar a categoria na lista, sem pedir nada à pessoa.
 */
class CategoryColorService
{
    /**
     * Cores legíveis nos dois temas e longe do verde (receita) e do terracota (despesa).
     */
    public const PALETTE = [
        '#06B6D4', // ciano
        '#D946EF', // fúcsia
        '#84CC16', // lima
        '#EC4899', // rosa
        '#3B82F6', // azul
        '#F59E0B', // âmbar
        '#8B5CF6', // violeta
    ];

    /**
     * A cor da paleta menos usada entre as categorias que a pessoa vê; no empate, a primeira.
     */
    public function nextFor(User $user): string
    {
        $used = Category::query()
            ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', $user->id))
            ->pluck('color')
            ->countBy(fn ($color) => strtoupper((string) $color));

        return collect(self::PALETTE)->sortBy(fn ($color) => $used->get($color, 0))->first();
    }
}
