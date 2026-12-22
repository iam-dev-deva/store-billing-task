<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'price' => Money::format($this->price_paise),
            'price_paise' => $this->price_paise,
            'tax_percent' => $this->tax_percent,
            'stock_on_hand' => $this->stock_on_hand,
        ];
    }
}
