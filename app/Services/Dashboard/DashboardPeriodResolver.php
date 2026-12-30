<?php

namespace App\Services\Dashboard;

use Carbon\Carbon;

class DashboardPeriodResolver
{
    public const PERIODS = ['current', 'last', 'last3', 'last6', 'year', 'custom'];

    /**
     * Resolve month/year e intervalo de datas a partir do período selecionado.
     *
     * @return array{month: int, year: int, start_date: Carbon, end_date: Carbon}
     */
    public function resolve(string $period, ?string $customStart = null, ?string $customEnd = null): array
    {
        $now = Carbon::now();

        if ($period === 'custom' && $customStart && $customEnd) {
            try {
                $start = Carbon::parse($customStart)->startOfDay();
                $end = Carbon::parse($customEnd)->endOfDay();
                if ($start->lte($end)) {
                    return [
                        'month' => $end->month,
                        'year' => $end->year,
                        'start_date' => $start,
                        'end_date' => $end,
                    ];
                }
            } catch (\Exception $e) {
                // Fall through to default
            }
        }

        return match ($period) {
            'current' => [
                'month' => $now->month,
                'year' => $now->year,
                'start_date' => $now->copy()->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            'last' => [
                'month' => $now->copy()->subMonthNoOverflow()->month,
                'year' => $now->copy()->subMonthNoOverflow()->year,
                'start_date' => $now->copy()->subMonthNoOverflow()->startOfMonth(),
                'end_date' => $now->copy()->subMonthNoOverflow()->endOfMonth(),
            ],
            'last3' => [
                'month' => $now->month,
                'year' => $now->year,
                'start_date' => $now->copy()->subMonthsNoOverflow(2)->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            'last6' => [
                'month' => $now->month,
                'year' => $now->year,
                'start_date' => $now->copy()->subMonthsNoOverflow(5)->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
            'year' => [
                'month' => $now->month,
                'year' => $now->year,
                'start_date' => $now->copy()->startOfYear(),
                'end_date' => $now->copy()->endOfYear(),
            ],
            default => [
                'month' => $now->month,
                'year' => $now->year,
                'start_date' => $now->copy()->startOfMonth(),
                'end_date' => $now->copy()->endOfMonth(),
            ],
        };
    }
}
