<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Leitura dos parâmetros da URL: o que não for válido vira null, e a tela usa o padrão dela.
 */
class QueryFilters
{
    /**
     * @param  array<int, string>  $allowed
     */
    public static function oneOf(Request $request, string $key, array $allowed): ?string
    {
        $value = $request->query($key);

        return in_array($value, $allowed, true) ? $value : null;
    }

    public static function positiveInt(Request $request, string $key): ?int
    {
        $value = $request->query($key);

        // Até 9 dígitos: acima disso o offset da paginação estoura
        return is_string($value) && preg_match('/^[1-9]\d{0,8}$/D', $value) ? (int) $value : null;
    }

    /**
     * Data existente no formato Y-m-d.
     */
    public static function date(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $value : null;
    }

    /**
     * `start_date` e `end_date`. Com a final antes da inicial, o intervalo inteiro é ignorado.
     *
     * @return array{0: ?string, 1: ?string}
     */
    public static function dateRange(Request $request): array
    {
        $start = self::date($request, 'start_date');
        $end = self::date($request, 'end_date');

        return $start && $end && $start > $end ? [null, null] : [$start, $end];
    }
}
