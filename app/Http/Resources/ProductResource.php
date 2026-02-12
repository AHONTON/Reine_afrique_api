<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'categoryId' => $this->category_id,
            'stock' => (float) $this->stock,
            'pricePerMeter' => (float) $this->price_per_meter,
            'description' => $this->description,
            'image' => $this->image,
            'is_available' => (bool) $this->is_available,
            'is_promo' => (bool) $this->is_promo,
        ];
    }
}
