<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'categoryId' => ['sometimes', 'required'], // Accepte ID (int) ou Nom (string)
            'stock' => ['sometimes', 'required', 'numeric', 'min:0'],
            'pricePerMeter' => ['sometimes', 'required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable'],
            'is_available' => ['sometimes', 'boolean'],
            'is_promo' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('categoryId')) {
            // Convertir categoryId en integer si c'est une chaîne
            $categoryId = $this->categoryId;
            if (is_string($categoryId) && is_numeric($categoryId)) {
                $categoryId = (int) $categoryId;
            }
            $this->merge([
                'categoryId' => $categoryId,
                'category_id' => $categoryId,
            ]);
        }
        if ($this->has('pricePerMeter')) {
            // Convertir pricePerMeter en float si c'est une chaîne
            $pricePerMeter = $this->pricePerMeter;
            if (is_string($pricePerMeter) && is_numeric($pricePerMeter)) {
                $pricePerMeter = (float) $pricePerMeter;
            }
            $this->merge([
                'pricePerMeter' => $pricePerMeter,
                'price_per_meter' => $pricePerMeter,
            ]);
        }
    }
}
