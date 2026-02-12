<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function export(Request $request, string $type): StreamedResponse|JsonResponse
    {
        $format = $request->input('format', 'csv');

        if (!in_array($format, ['csv', 'xlsx'])) {
            return response()->json([
                'message' => 'Format non supporté. Utilisez csv ou xlsx',
                'error' => 'invalid_format',
            ], 400);
        }

        if (!in_array($type, ['clients', 'orders', 'finance', 'stock'])) {
            return response()->json([
                'message' => 'Type d\'export non supporté',
                'error' => 'invalid_type',
            ], 400);
        }

        $filename = $this->getFilename($type, $format);
        $headers = $this->getHeaders($format, $filename);

        return response()->stream(function () use ($type, $format) {
            $this->exportData($type, $format);
        }, 200, $headers);
    }

    private function getFilename(string $type, string $format): string
    {
        $date = now()->format('Y-m-d');
        return "{$type}-{$date}.{$format}";
    }

    private function getHeaders(string $format, string $filename): array
    {
        if ($format === 'xlsx') {
            return [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ];
        }

        return [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];
    }

    private function exportData(string $type, string $format): void
    {
        $output = fopen('php://output', 'w');

        // BOM UTF-8 pour Excel
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

        match ($type) {
            'clients' => $this->exportClients($output, $format),
            'orders' => $this->exportOrders($output, $format),
            'finance' => $this->exportFinance($output, $format),
            'stock' => $this->exportStock($output, $format),
        };

        fclose($output);
    }

    private function exportClients($output, string $format): void
    {
        fputcsv($output, ['ID', 'Nom', 'Email', 'Téléphone', 'Adresse', 'Total Commandes', 'Total Dépensé (XOF)'], ';');

        Client::withCount('orders')
            ->withSum(['orders as total_spent' => function ($query) {
                $query->where('status', '!=', 'annulee');
            }], 'total')
            ->chunk(100, function ($clients) use ($output) {
                foreach ($clients as $client) {
                    fputcsv($output, [
                        $client->id,
                        $client->name,
                        $client->email,
                        $client->phone,
                        $client->address ?? '',
                        $client->orders_count,
                        number_format($client->total_spent ?? 0, 2, ',', ' '),
                    ], ';');
                }
            });
    }

    private function exportOrders($output, string $format): void
    {
        fputcsv($output, ['ID', 'Date', 'Statut', 'Client', 'Total (XOF)', 'Source'], ';');

        Order::with('client')
            ->orderBy('date', 'desc')
            ->chunk(100, function ($orders) use ($output) {
                foreach ($orders as $order) {
                    fputcsv($output, [
                        $order->id,
                        $order->date->format('Y-m-d H:i:s'),
                        $order->status,
                        $order->client->name,
                        number_format($order->total, 2, ',', ' '),
                        $order->source,
                    ], ';');
                }
            });
    }

    private function exportFinance($output, string $format): void
    {
        fputcsv($output, ['ID', 'Date', 'Type', 'Description', 'Montant (XOF)'], ';');

        Transaction::orderBy('date', 'desc')
            ->chunk(100, function ($transactions) use ($output) {
                foreach ($transactions as $transaction) {
                    fputcsv($output, [
                        $transaction->id,
                        $transaction->date->format('Y-m-d H:i:s'),
                        $transaction->type,
                        $transaction->description,
                        number_format($transaction->amount, 2, ',', ' '),
                    ], ';');
                }
            });
    }

    private function exportStock($output, string $format): void
    {
        fputcsv($output, ['ID', 'Nom', 'Catégorie', 'Stock (m)', 'Prix/m (XOF)', 'Description'], ';');

        Product::with('category')
            ->chunk(100, function ($products) use ($output) {
                foreach ($products as $product) {
                    fputcsv($output, [
                        $product->id,
                        $product->name,
                        $product->category->name ?? 'Sans catégorie',
                        number_format($product->stock, 2, ',', ' '),
                        number_format($product->price_per_meter, 2, ',', ' '),
                        $product->description ?? '',
                    ], ';');
                }
            });
    }
}
