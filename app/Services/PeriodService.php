<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;

class PeriodService
{
    public function getDateRange(Request $request): array
    {
        $period = $request->input('period', 'month');

        return match ($period) {
            'day' => [
                'start' => Carbon::today()->startOfDay(),
                'end' => Carbon::today()->endOfDay(),
            ],
            'week' => [
                'start' => Carbon::now()->startOfWeek(),
                'end' => Carbon::now()->endOfWeek(),
            ],
            'month' => [
                'start' => Carbon::now()->startOfMonth(),
                'end' => Carbon::now()->endOfMonth(),
            ],
            'custom' => $this->getCustomDateRange($request),
            default => [
                'start' => Carbon::now()->startOfMonth(),
                'end' => Carbon::now()->endOfMonth(),
            ],
        };
    }

    private function getCustomDateRange(Request $request): array
    {
        $startDate = $request->input('startDate');
        $endDate = $request->input('endDate');

        // Validation des dates
        if (!$startDate || !$endDate) {
            // Si les dates ne sont pas fournies, utiliser le mois actuel
            return [
                'start' => Carbon::now()->startOfMonth(),
                'end' => Carbon::now()->endOfMonth(),
            ];
        }

        try {
            $start = Carbon::parse($startDate)->startOfDay();
            $end = Carbon::parse($endDate)->endOfDay();

            // Vérifier que startDate < endDate
            if ($start->greaterThan($end)) {
                // Si startDate > endDate, inverser les dates
                return [
                    'start' => $end->copy()->startOfDay(),
                    'end' => $start->copy()->endOfDay(),
                ];
            }

            return [
                'start' => $start,
                'end' => $end,
            ];
        } catch (\Exception $e) {
            // En cas d'erreur de parsing, utiliser le mois actuel
            \Log::warning('Erreur de parsing des dates personnalisées', [
                'startDate' => $startDate,
                'endDate' => $endDate,
                'error' => $e->getMessage(),
            ]);

            return [
                'start' => Carbon::now()->startOfMonth(),
                'end' => Carbon::now()->endOfMonth(),
            ];
        }
    }
}
