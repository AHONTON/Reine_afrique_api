<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Client;
use App\Services\PeriodService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(
        private PeriodService $periodService
    ) {}

    public function stats(Request $request): JsonResponse
    {
        $dateRange = $this->periodService->getDateRange($request);

        $revenue = Order::whereBetween('date', [$dateRange['start'], $dateRange['end']])
            ->where('status', '!=', 'annulee')
            ->sum('total');

        $orders = Order::whereBetween('date', [$dateRange['start'], $dateRange['end']])
            ->count();

        // Compter les clients créés dans la période (nouveaux clients)
        $clients = Client::whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->count();

        $lowStock = Product::where('stock', '<', 10)->count();

        return response()->json([
            'revenue' => (float) $revenue,
            'orders' => $orders,
            'clients' => $clients,
            'lowStock' => $lowStock,
        ]);
    }

    public function sales(Request $request): JsonResponse
    {
        $dateRange = $this->periodService->getDateRange($request);

        // Utiliser une approche compatible avec MySQL/PostgreSQL/SQLite
        $sales = Order::whereBetween('date', [$dateRange['start'], $dateRange['end']])
            ->where('status', '!=', 'annulee')
            ->get()
            ->groupBy(function ($order) {
                return $order->date->format('m');
            })
            ->map(function ($orders, $month) {
                $monthNames = [
                    '01' => 'Jan', '02' => 'Fév', '03' => 'Mar', '04' => 'Avr',
                    '05' => 'Mai', '06' => 'Jun', '07' => 'Jul', '08' => 'Aoû',
                    '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Déc',
                ];
                return [
                    'month' => $monthNames[$month] ?? $month,
                    'sales' => (float) $orders->sum('total'),
                ];
            })
            ->values()
            ->sortBy(function ($item) {
                $monthOrder = ['Jan' => 1, 'Fév' => 2, 'Mar' => 3, 'Avr' => 4, 'Mai' => 5, 'Jun' => 6,
                    'Jul' => 7, 'Aoû' => 8, 'Sep' => 9, 'Oct' => 10, 'Nov' => 11, 'Déc' => 12];
                return $monthOrder[$item['month']] ?? 99;
            })
            ->values();

        return response()->json($sales);
    }

    public function distribution(Request $request): JsonResponse
    {
        try {
            $dateRange = $this->periodService->getDateRange($request);

            $distribution = Order::whereBetween('date', [$dateRange['start'], $dateRange['end']])
                ->where('status', '!=', 'annulee')
                ->with(['items.product.category'])
                ->get()
                ->flatMap(function ($order) {
                    if (!$order->items || $order->items->isEmpty()) {
                        return collect([]);
                    }
                    
                    return $order->items->map(function ($item) {
                        // Protection contre les relations null
                        if (!$item->product) {
                            return [
                                'category' => 'Autres',
                                'amount' => (float) ($item->quantity * $item->price),
                            ];
                        }
                        
                        $categoryName = $item->product->category?->name ?? 'Autres';
                        $amount = (float) ($item->quantity * $item->price);
                        
                        return [
                            'category' => $categoryName,
                            'amount' => $amount,
                        ];
                    })->filter(); // Filtrer les valeurs null
                })
                ->groupBy('category')
                ->map(function ($items, $category) {
                    return [
                        'name' => $category,
                        'value' => (float) $items->sum('amount'),
                    ];
                })
                ->values();

            // Si aucune distribution, retourner un tableau vide
            return response()->json($distribution->isEmpty() ? [] : $distribution);
        } catch (\Exception $e) {
            // Logger l'erreur pour debugging
            \Log::error('Erreur dans distribution dashboard', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Retourner un tableau vide en cas d'erreur
            return response()->json([]);
        }
    }
}
