<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['nullable', 'integer', 'exists:clients,id', 'required_without:guest_info'],
            'guest_info' => ['nullable', 'array', 'required_without:client_id'],
            'guest_info.nom' => ['required_with:guest_info', 'string'],
            'guest_info.prenom' => ['required_with:guest_info', 'string'],
            'guest_info.telephone' => ['required_with:guest_info', 'string'],
            'date' => ['required', 'date'],
            'status' => ['required', 'string', Rule::in(['en_discussion', 'confirmee', 'en_preparation', 'livree', 'annulee', 'en_attente', 'valide', 'refuse'])],
            'delivery_status' => ['nullable', 'string', Rule::in(['en_cours', 'livre', 'non_livre', 'en_attente'])],
            'source' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
        ];
    }
}
