<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Http\Resources\ClientDetailResource;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;

class ClientController extends Controller
{
    public function __construct(
        private OrderService $orderService
    ) {}
    /**
     * Synchronise les commandes avec guest_info vers les clients, puis retourne le nombre synchronisé.
     */
    public function syncFromOrders(): JsonResponse
    {
        $result = $this->orderService->syncGuestOrdersToClients();
        $totalClients = Client::count();
        return response()->json([
            'message' => $result['synced'] > 0
                ? sprintf('%d commande(s) rattachée(s) à des clients. Total : %d client(s).', $result['synced'], $totalClients)
                : sprintf('Aucune commande à synchroniser. Total : %d client(s).', $totalClients),
            'synced' => $result['synced'],
            'errors' => $result['errors'],
            'total_clients' => $totalClients,
        ]);
    }

    /**
     * Liste de tous les clients (aucune limite, pour l'onglet Clients du dashboard).
     * Inclut les clients créés manuellement et ceux issus des formulaires de commande.
     */
    public function index(): JsonResponse
    {
        $clients = Client::query()
            ->withCount('orders')
            ->withSum(['orders as total_spent' => function ($query) {
                $query->where('status', '!=', 'annulee');
            }], 'total')
            ->orderByDesc('id')
            ->get();

        $data = $clients->map(fn (Client $client) => (new ClientResource($client))->resolve())->values()->all();

        $response = response()->json($data);
        $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->header('Pragma', 'no-cache');
        $response->header('Expires', '0');
        $response->header('X-Total-Clients', (string) count($data));
        return $response;
    }

    public function show(string $id): ClientDetailResource|JsonResponse
    {
        $client = Client::withCount('orders')
            ->withSum(['orders as total_spent' => function ($query) {
                $query->where('status', '!=', 'annulee');
            }], 'total')
            ->with(['orders' => function ($query) {
                $query->orderBy('date', 'desc');
            }])
            ->find($id);

        if (!$client) {
            return response()->json([
                'message' => 'Client non trouvé',
                'error' => 'not_found',
            ], 404);
        }

        $resource = new ClientDetailResource($client);
        return response()->json($resource->resolve());
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        $client = Client::create($request->validated());
        
        // S'assurer que totalOrders et totalSpent sont à 0 pour un nouveau client
        $client->loadCount('orders');
        $client->loadSum(['orders as total_spent' => function ($query) {
            $query->where('status', '!=', 'annulee');
        }], 'total');

        return response()->json([
            'message' => 'Client créé avec succès',
            'client' => (new ClientResource($client))->resolve(),
        ], 201);
    }

    public function update(UpdateClientRequest $request, string $id): JsonResponse
    {
        $client = Client::find($id);

        if (!$client) {
            return response()->json([
                'message' => 'Client non trouvé',
                'error' => 'not_found',
            ], 404);
        }

        $client->update($request->validated());

        // Recharger avec les relations et counts
        $client->loadCount('orders');
        $client->loadSum(['orders as total_spent' => function ($query) {
            $query->where('status', '!=', 'annulee');
        }], 'total');

        return response()->json([
            'message' => 'Client modifié avec succès',
            'client' => (new ClientResource($client->fresh()))->resolve(),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $client = Client::find($id);

        if (!$client) {
            return response()->json([
                'message' => 'Client non trouvé',
                'error' => 'not_found',
            ], 404);
        }

        $client->delete();

        return response()->json([
            'message' => 'Client supprimé avec succès',
        ]);
    }
}
