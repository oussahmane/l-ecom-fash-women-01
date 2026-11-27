<?php

namespace App\Dashboard;

use Illuminate\Support\Carbon;

final class DashboardPeriod
{
    /**
     * @param  array<string, mixed>|null  $filters
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function between(?array $filters = null): array
    {
        $now = now()->timezone('Africa/Algiers');
        $key = is_array($filters) ? (string) ($filters['range'] ?? 'last_30') : 'last_30';

        return match ($key) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'last_7' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'last_month' => [
                $now->copy()->subMonthNoOverflow()->startOfMonth(),
                $now->copy()->subMonthNoOverflow()->endOfMonth(),
            ],
            'custom' => self::custom($filters ?? [], $now),
            default => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: Carbon, 1: Carbon}
     */
    private static function custom(array $filters, Carbon $now): array
    {
        $from = filled($filters['from'] ?? null)
            ? Carbon::parse((string) $filters['from'], 'Africa/Algiers')->startOfDay()
            : $now->copy()->subDays(29)->startOfDay();
        $until = filled($filters['until'] ?? null)
            ? Carbon::parse((string) $filters['until'], 'Africa/Algiers')->endOfDay()
            : $now->copy()->endOfDay();

        if ($until->lessThan($from)) {
            return [$until->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $until];
    }
}
