<?php

namespace App\Http\Controllers;

use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Services\PeriodService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function __construct(
        private PeriodService $periodService
    ) {}

    public function stats(Request $request): JsonResponse
    {
        $dateRange = $this->periodService->getDateRange($request);

        // Revenus journaliers (du jour actuel)
        $daily = Transaction::where('type', 'vente')
            ->whereDate('date', today())
            ->sum('amount');

        // Revenus hebdomadaires (de la semaine actuelle)
        $weekly = Transaction::where('type', 'vente')
            ->whereBetween('date', [
                now()->startOfWeek(),
                now()->endOfWeek()
            ])
            ->sum('amount');

        // Revenus mensuels (du mois actuel)
        $monthly = Transaction::where('type', 'vente')
            ->whereBetween('date', [
                now()->startOfMonth(),
                now()->endOfMonth()
            ])
            ->sum('amount');

        return response()->json([
            'daily' => (float) $daily,
            'weekly' => (float) $weekly,
            'monthly' => (float) $monthly,
        ]);
    }

    public function transactions(Request $request): AnonymousResourceCollection
    {
        $dateRange = $this->periodService->getDateRange($request);

        $transactions = Transaction::whereBetween('date', [$dateRange['start'], $dateRange['end']])
            ->orderBy('date', 'desc')
            ->get();

        return TransactionResource::collection($transactions);
    }

    public function revenue(Request $request): JsonResponse
    {
        $dateRange = $this->periodService->getDateRange($request);
        $period = $request->input('period', 'month');

        $revenue = Transaction::whereBetween('date', [$dateRange['start'], $dateRange['end']])
            ->where('type', 'vente')
            ->select(
                DB::raw('DATE(date) as date'),
                DB::raw('SUM(amount) as revenue')
            )
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get()
            ->map(function ($item) use ($period) {
                $date = \Carbon\Carbon::parse($item->date);
                
                if ($period === 'month') {
                    return [
                        'date' => $date->format('Y-m'),
                        'revenue' => (float) $item->revenue,
                    ];
                } else {
                    return [
                        'date' => $date->format('Y-m-d'),
                        'revenue' => (float) $item->revenue,
                    ];
                }
            });

        return response()->json($revenue);
    }
}
