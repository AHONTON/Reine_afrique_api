<?php

namespace App\Http\Resources;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date->toIso8601String(),
            'status' => $this->status,
            'delivery_status' => $this->delivery_status,
            'amount' => (float) $this->total,
            'client' => $this->when($this->client, function () {
                $email = $this->client->email;
                if (Client::isPlaceholderEmail($email)) {
                    $email = null;
                }
                return [
                    'id' => $this->client->id,
                    'name' => $this->client->name,
                    'email' => $email,
                    'phone' => $this->client->phone ?? null,
                    'address' => $this->client->address ?? null,
                    'city' => $this->client->city ?? null,
                ];
            }),
            'guest_info' => $this->guest_info,
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'quantity' => (float) $item->quantity,
                        'price' => (float) $item->price,
                        'product' => $item->product ? [
                            'id' => $item->product->id,
                            'name' => $item->product->name,
                        ] : null,
                    ];
                })->values()->all();
            }),
        ];
    }
}
