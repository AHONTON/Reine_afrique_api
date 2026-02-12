<?php

namespace App\Http\Resources;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $email = $this->email;
        if (Client::isPlaceholderEmail($email)) {
            $email = null;
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $email,
            'phone' => $this->phone,
            'address' => $this->address,
            'totalOrders' => $this->orders_count ?? $this->total_orders ?? 0,
            'totalSpent' => (float) ($this->total_spent ?? 0),
        ];
    }
}
