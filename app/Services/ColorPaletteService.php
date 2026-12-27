<?php

namespace App\Services;

use App\Models\Category;
use App\Models\FinancialGoal;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * A cor de categorias e metas é escolhida pelo app: ajuda a achar o item na lista, sem pedir nada à pessoa.
 */
class ColorPaletteService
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
     * Cor para a próxima categoria: conta as padrão e as da própria pessoa.
     */
    public function nextForCategory(User $user): string
    {
        return $this->leastUsed(Category::query()
            ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', $user->id))
            ->pluck('color'));
    }

    /**
     * Cor para a próxima meta da pessoa.
     */
    public function nextForGoal(User $user): string
    {
        return $this->leastUsed(FinancialGoal::where('user_id', $user->id)->pluck('color'));
    }

    /**
     * A cor da paleta menos usada; no empate, a primeira.
     */
    private function leastUsed(Collection $colors): string
    {
        $used = $colors->countBy(fn ($color) => strtoupper((string) $color));

        return collect(self::PALETTE)->sortBy(fn ($color) => $used->get($color, 0))->first();
    }
}
