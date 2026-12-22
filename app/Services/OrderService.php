<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Jobs\SendOrderConfirmation;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * @param array{email:string, name?:?string, items:array<int,array{product_id:int,quantity:int}>, amount_tendered_paise?:?int} $data
     */
    public function create(array $data): Order
    {
        $order = DB::transaction(function () use ($data) {
            $customer = Customer::firstOrCreate(
                ['email' => strtolower(trim($data['email']))],
                ['name' => $data['name'] ?? '']
            );

            // Same product on two lines? Merge, so the stock check sees the true total.
            $wanted = collect($data['items'])
                ->groupBy('product_id')
                ->map(fn($lines) => (int) $lines->sum('quantity'));

            // Lock rows in a consistent order on MySQL/PostgreSQL.
            // SQLite serializes writers at the start of the transaction.
            $products = Product::whereIn('id', $wanted->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $shortages = [];
            foreach ($wanted as $productId => $qty) {
                $product = $products[$productId];
                if ($product->stock_on_hand < $qty) {
                    $shortages[] = [
                        'product_id' => $product->id,
                        'name' => $product->name,
                        'requested' => $qty,
                        'available' => $product->stock_on_hand,
                    ];
                }
            }
            if ($shortages) {
                throw new InsufficientStockException($shortages);
            }

            $lines = [];
            $subtotal = $tax = 0;
            foreach ($wanted as $productId => $qty) {
                $product = $products[$productId];
                $lineSub = $product->price_paise * $qty;
                $lineTax = $this->tax($lineSub, (string) $product->tax_percent);

                $lines[] = [
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_price_paise' => $product->price_paise,
                    'tax_percent' => $product->tax_percent,
                    'line_subtotal_paise' => $lineSub,
                    'line_tax_paise' => $lineTax,
                    'line_total_paise' => $lineSub + $lineTax,
                ];
                $subtotal += $lineSub;
                $tax += $lineTax;
            }
            $grand = $subtotal + $tax;

            $tendered = $data['amount_tendered_paise'] ?? null;
            if ($tendered !== null && $tendered < $grand) {
                throw ValidationException::withMessages([
                    'amount_tendered' => 'Amount given is less than the grand total.',
                ]);
            }

            $order = $customer->orders()->create([
                'subtotal_paise' => $subtotal,
                'tax_paise' => $tax,
                'grand_total_paise' => $grand,
                'amount_tendered_paise' => $tendered,
                'change_due_paise' => $tendered !== null ? $tendered - $grand : null,
            ]);
            $order->items()->createMany($lines);

            foreach ($wanted as $productId => $qty) {
                $product = $products[$productId];
                $product->decrement('stock_on_hand', $qty);
                StockMovement::create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'change' => -$qty,
                    'stock_after' => $product->stock_on_hand,
                    'reason' => 'order',
                ]);
            }

            return $order;
        }, attempts: 3);

        // Dispatched only after the transaction committed, so the job never sees a rolled-back order.
        SendOrderConfirmation::dispatch($order->id);

        return $order->load(['customer', 'items.product']);
    }

    /** Half-up rounding in integer maths. tax_percent like "8.00" -> 800 basis points. */
    public function tax(int $amountPaise, string $taxPercent): int
    {
        $bps = (int) round(((float) $taxPercent) * 100);

        return intdiv($amountPaise * $bps + 5000, 10000);
    }
}
