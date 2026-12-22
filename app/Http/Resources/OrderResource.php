<?php

namespace App\Http\Resources;

use App\Services\ChangeCalculator;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $change = $this->change_due_paise !== null
            ? app(ChangeCalculator::class)->breakdown($this->change_due_paise)
            : null;

        return [
            'id' => $this->id,
            'number' => $this->number,
            'receipt_url' => \Illuminate\Support\Facades\URL::signedRoute('receipt', ['order' => $this->id]),
            'created_at' => $this->created_at?->toIso8601String(),
            'customer' => ['name' => $this->customer->name, 'email' => $this->customer->email],
            'items' => $this->items->map(fn($i) => [
                'product_id' => $i->product_id,
                'name' => $i->product->name,
                'quantity' => $i->quantity,
                'unit_price' => Money::format($i->unit_price_paise),
                'tax_percent' => $i->tax_percent,
                'line_subtotal' => Money::format($i->line_subtotal_paise),
                'line_tax' => Money::format($i->line_tax_paise),
                'line_total' => Money::format($i->line_total_paise),
            ]),
            'subtotal' => Money::format($this->subtotal_paise),
            'tax' => Money::format($this->tax_paise),
            'grand_total' => Money::format($this->grand_total_paise),
            'amount_tendered' => $this->amount_tendered_paise !== null ? Money::format($this->amount_tendered_paise) : null,
            'change_due' => $this->change_due_paise !== null ? Money::format($this->change_due_paise) : null,
            'change_breakdown' => $change,
        ];
    }
}
