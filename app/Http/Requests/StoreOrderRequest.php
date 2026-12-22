<?php

namespace App\Http\Requests;

use App\Models\Customer;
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
        $isNew = ! Customer::where('email', strtolower((string) $this->input('email')))->exists();

        return [
            'email' => ['required', 'email:rfc', 'max:255'],
            // Name is optional for returning customers (auto-filled), required for new ones.
            'name' => [Rule::requiredIf($isNew), 'nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'amount_tendered' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /** Service-ready payload (money converted to paise). */
    public function payload(): array
    {
        $data = $this->validated();
        $data['amount_tendered_paise'] = isset($data['amount_tendered'])
            ? \App\Support\Money::toPaise($data['amount_tendered'])
            : null;
        unset($data['amount_tendered']);

        return $data;
    }
}
