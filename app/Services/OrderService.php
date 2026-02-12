<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Trouve un client existant ou en crée un à partir des infos invité (commande plateforme).
     * Met à jour le client si trouvé avec les nouvelles infos (nom, adresse, email).
     */
    public function findOrCreateClientFromGuestInfo(array $guestInfo): Client
    {
        $guestInfo = array_map(function ($v) {
            return is_string($v) ? trim($v) : $v;
        }, $guestInfo);

        $phone = $this->normalizePhone((string) ($guestInfo['telephone'] ?? $guestInfo['phone'] ?? ''));
        $email = isset($guestInfo['email']) && trim((string) $guestInfo['email']) !== ''
            ? trim($guestInfo['email'])
            : null;
        $name = trim(($guestInfo['nom'] ?? '') . ' ' . ($guestInfo['prenom'] ?? ''));
        if ($name === '') {
            $name = 'Client ' . ($phone !== '' ? substr($phone, -4) : 'Inconnu');
        }
        $address = $this->buildAddress($guestInfo);

        $client = null;
        if ($phone !== '') {
            $client = $this->findClientByPhone($phone);
        }
        if ($client === null && $email !== null) {
            $client = Client::where('email', $email)->first();
        }

        if ($client) {
            $client->name = $name;
            if ($address !== null) {
                $client->address = $address;
            }
            if ($email !== null) {
                $client->email = $email;
            }
            // Garder le téléphone normalisé pour éviter doublons
            if ($phone !== '') {
                $client->phone = $phone;
            }
            $client->save();
            return $client;
        }

        // Email obligatoire en base : placeholder unique si non fourni
        $emailValue = $email ?? ('sans-email-' . ($phone ?: uniqid('', true)) . '@reine-afrique.local');

        return Client::create([
            'name' => $name,
            'email' => $emailValue,
            'phone' => $phone ?: 'non-renseigné',
            'address' => $address,
        ]);
    }

    /**
     * Normalise le téléphone : uniquement chiffres (et + en tête si présent).
     * Permet d'éviter les doublons (22997000000 = 97000000 = +229 97 00 00 00).
     */
    private function normalizePhone(string $value): string
    {
        $value = trim($value);
        $value = preg_replace('/\s+/', '', $value);
        // Garder uniquement chiffres et + en première position
        $digits = preg_replace('/[^\d]/', '', $value);
        if ($digits === '') {
            return '';
        }
        // Bénin : si commence par 229, garder tel quel; sinon préfixer 229 si 8 chiffres
        if (str_starts_with($digits, '229') && strlen($digits) >= 12) {
            return $digits;
        }
        if (! str_starts_with($digits, '229') && strlen($digits) <= 8) {
            return '229' . $digits;
        }
        return $digits;
    }

    /** Trouve un client par téléphone (comparaison sur chiffres normalisés) */
    private function findClientByPhone(string $normalizedPhone): ?Client
    {
        if ($normalizedPhone === '') {
            return null;
        }
        $digits = preg_replace('/[^\d]/', '', $normalizedPhone);
        $all = Client::all();
        foreach ($all as $client) {
            $clientDigits = preg_replace('/[^\d]/', '', (string) $client->phone);
            if ($clientDigits !== '' && $clientDigits === $digits) {
                return $client;
            }
        }
        return null;
    }

    private function buildAddress(array $guestInfo): ?string
    {
        $parts = array_filter([
            $guestInfo['address'] ?? $guestInfo['adresse'] ?? null,
            $guestInfo['city'] ?? $guestInfo['ville'] ?? null,
        ]);
        $address = implode(', ', array_map('trim', $parts));
        return $address !== '' ? $address : null;
    }

    /**
     * Synchronise les commandes avec guest_info vers les clients (rattrapage).
     * Retourne ['synced' => int, 'errors' => int].
     */
    public function syncGuestOrdersToClients(): array
    {
        $orders = Order::whereNotNull('guest_info')->get();
        $synced = 0;
        $errors = 0;

        foreach ($orders as $order) {
            $guestInfo = $order->guest_info;
            if (! is_array($guestInfo) || (empty($guestInfo['telephone']) && empty($guestInfo['phone']) && empty($guestInfo['nom']) && empty($guestInfo['prenom']))) {
                continue;
            }
            try {
                $client = $this->findOrCreateClientFromGuestInfo($guestInfo);
                $order->client_id = $client->id;
                $order->saveQuietly();
                $synced++;
            } catch (\Throwable $e) {
                $errors++;
            }
        }

        return ['synced' => $synced, 'errors' => $errors];
    }

    public function updateOrderStatus(Order $order, ?string $newStatus = null, ?string $deliveryStatus = null): void
    {
        DB::transaction(function () use ($order, $newStatus, $deliveryStatus) {
            $oldStatus = $order->status;
            
            if ($newStatus) {
                $order->status = $newStatus;
            }
            if ($deliveryStatus) {
                $order->delivery_status = $deliveryStatus;
            }
            
            $order->save();

            // Si la commande passe à "confirmee" ou "valide" (selon votre logique métier), décrémenter le stock
             // Le nouveau flux est: En attente -> Valide -> Paiement -> Livraison
            // On peut décrémenter au moment de "valide" ou "confirmee"
            if (($newStatus === 'confirmee' || $newStatus === 'valide') && !in_array($oldStatus, ['confirmee', 'valide'])) {
                $this->decrementStock($order);
                // On peut aussi créer la transaction ici ou attendre
                $this->createSaleTransaction($order);
            }

            // Si la commande est annulée/refusée et était confirmée/validée, restaurer le stock
            if (($newStatus === 'annulee' || $newStatus === 'refuse') && in_array($oldStatus, ['confirmee', 'valide'])) {
                $this->restoreStock($order);
            }
        });
    }

    private function decrementStock(Order $order): void
    {
        foreach ($order->items as $item) {
            $product = Product::find($item->product_id);
            if ($product) {
                $product->stock -= $item->quantity;
                $product->save();
            }
        }
    }

    private function restoreStock(Order $order): void
    {
        foreach ($order->items as $item) {
            $product = Product::find($item->product_id);
            if ($product) {
                $product->stock += $item->quantity;
                $product->save();
            }
        }
    }

    private function createSaleTransaction(Order $order): void
    {
        Transaction::create([
            'date' => now(),
            'type' => 'vente',
            'description' => 'Vente de commande #' . $order->id,
            'amount' => $order->total,
            'order_id' => $order->id,
        ]);
    }
}
