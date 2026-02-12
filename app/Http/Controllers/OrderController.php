<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService
    ) {}

    public function index(): JsonResponse
    {
        $query = Order::with(['client', 'items.product']);

        if (request()->has('status')) {
            $query->where('status', request('status'));
        }

        $orders = $query->orderBy('date', 'desc')->get();

        $data = OrderResource::collection($orders)->collection->map(function ($resource) {
            return $resource->resolve();
        })->all();

        $response = response()->json($data);
        // Désactiver le cache HTTP
        $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->header('Pragma', 'no-cache');
        $response->header('Expires', '0');
        return $response;
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();

            $clientId = $validated['client_id'] ?? null;
            $guestInfo = $validated['guest_info'] ?? null;
            if ($guestInfo !== null) {
                $guestInfo = is_array($guestInfo) ? $guestInfo : (array) $guestInfo;
                if (! empty($guestInfo['telephone']) || ! empty($guestInfo['nom']) || ! empty($guestInfo['prenom'])) {
                    $client = $this->orderService->findOrCreateClientFromGuestInfo($guestInfo);
                    $clientId = $client->id;
                }
            }

            $order = DB::transaction(function () use ($validated, $clientId) {
                $order = Order::create([
                    'client_id' => $clientId,
                    'guest_info' => $validated['guest_info'] ?? null,
                    'date' => $validated['date'],
                    'status' => $validated['status'],
                    'delivery_status' => $validated['delivery_status'] ?? 'en_attente',
                    'source' => $validated['source'] ?? 'dashboard',
                    'total' => 0,
                ]);

                // Créer les items de la commande
                foreach ($validated['items'] as $itemData) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $itemData['product_id'],
                        'quantity' => $itemData['quantity'],
                        'price' => $itemData['price'],
                    ]);
                }

                // Recalculer le total
                $order->calculateTotal();

                return $order->fresh()->load(['client', 'items.product']);
            });

            return response()->json([
                'message' => 'Commande créée avec succès',
                'order' => (new OrderResource($order))->resolve(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la création de la commande',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateStatus(UpdateOrderStatusRequest $request, string $orderId): JsonResponse
    {
        $order = Order::find($orderId);

        if (!$order) {
            return response()->json([
                'message' => 'Commande non trouvée',
                'error' => 'not_found',
            ], 404);
        }

        $validated = $request->validated();
        $this->orderService->updateOrderStatus(
            $order, 
            $validated['status'] ?? null, 
            $validated['delivery_status'] ?? null
        );

        return response()->json([
            'message' => 'Statut mis à jour avec succès',
            'order' => (new OrderResource($order->fresh()->load(['client', 'items.product'])))->resolve(),
        ]);
    }
}
