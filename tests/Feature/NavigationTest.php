<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_links_to_all_four_screens(): void
    {
        $routes = ['billing', 'history', 'products', 'low-stock'];
        foreach ($routes as $route) {
            $page = $this->get(route($route))->assertOk()->assertSee('aria-current="page"', false)
                ->assertSee('id="toasts"', false);
            foreach ($routes as $link) {
                $page->assertSee('href="' . route($link) . '"', false);
            }
        }
    }

    public function test_checkout_appears_in_history_and_stock_filter(): void
    {
        Queue::fake();
        $product = Product::factory()->create(['name' => 'Tea', 'stock_on_hand' => 5]);
        $this->postJson('/api/orders', [
            'email' => 'test@example.com',
            'name' => 'Sam',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->get('/orders?email=test@example.com')->assertOk()->assertSee('Sam')->assertSee('Tea')
            ->assertSee('Order history loaded.');
        $this->get('/products')->assertOk()->assertSee('Tea');
        $this->get('/low-stock?threshold=4')->assertOk()->assertDontSee('Tea');
        $this->get('/low-stock?threshold=5')->assertOk()->assertSee('Tea')->assertSee('Filter applied.');
    }

    public function test_validation_and_missing_customer_notifications(): void
    {
        $this->get('/orders?email=unknown@example.com')->assertOk()
            ->assertSee("toast('info', 'No customer found", false);
        $this->from('/low-stock')->followingRedirects()->get('/low-stock?threshold=0')
            ->assertOk()->assertSee("toast('warning', 'The threshold", false);
    }
}
