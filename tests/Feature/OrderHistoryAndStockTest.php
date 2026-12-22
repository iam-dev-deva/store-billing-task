<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderHistoryAndStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_order_history_for_customer_by_email(): void
    {
        $p = Product::factory()->create(['stock_on_hand' => 50]);
        Customer::factory()->create(['email' => 'a@example.com']);
        foreach ([1, 2] as $qty) {
            $this->postJson('/api/orders', ['email' => 'a@example.com', 'items' => [['product_id' => $p->id, 'quantity' => $qty]]])->assertCreated();
        }

        $this->getJson('/api/orders?email=a@example.com')
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.items.0.quantity', 2);   // newest first
    }

    public function test_history_404_for_unknown_email_and_422_without_email(): void
    {
        $this->getJson('/api/orders?email=nobody@example.com')->assertNotFound();
        $this->getJson('/api/orders')->assertStatus(422);
    }

    public function test_low_stock_uses_configured_threshold_and_override(): void
    {
        Product::factory()->create(['name' => 'Low', 'stock_on_hand' => 4]);
        Product::factory()->create(['name' => 'Mid', 'stock_on_hand' => 15]);
        Product::factory()->create(['name' => 'High', 'stock_on_hand' => 90]);

        config(['inventory.low_stock_threshold' => 10]);
        $this->getJson('/api/products/low-stock')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Low')->assertJsonPath('threshold', 10);

        $this->getJson('/api/products/low-stock?threshold=20')->assertOk()->assertJsonCount(2, 'data');
    }
}
