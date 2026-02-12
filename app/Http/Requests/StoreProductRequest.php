<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'categoryId' => ['required'], // Accepte ID (int) ou Nom (string) pour création auto
            'stock' => ['required', 'numeric', 'min:0'],
            'pricePerMeter' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable'], // Accepte fichier ou URL
            'is_available' => ['boolean'],
            'is_promo' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Convertir categoryId en integer si c'est une chaîne
        $categoryId = $this->categoryId;
        if (is_string($categoryId) && is_numeric($categoryId)) {
            $categoryId = (int) $categoryId;
        }
        
        // Convertir pricePerMeter en float si c'est une chaîne
        $pricePerMeter = $this->pricePerMeter;
        if (is_string($pricePerMeter) && is_numeric($pricePerMeter)) {
            $pricePerMeter = (float) $pricePerMeter;
        }
        
        $this->merge([
            'categoryId' => $categoryId,
            'category_id' => $categoryId,
            'pricePerMeter' => $pricePerMeter,
            'price_per_meter' => $pricePerMeter,
        ]);
    }
}
