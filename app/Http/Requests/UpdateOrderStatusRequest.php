<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string', Rule::in(['en_discussion', 'confirmee', 'en_preparation', 'livree', 'annulee', 'en_attente', 'valide', 'refuse'])],
            'delivery_status' => ['sometimes', 'string', Rule::in(['en_cours', 'livre', 'non_livre', 'en_attente'])],
        ];
    }
}
