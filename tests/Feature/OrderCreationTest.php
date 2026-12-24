<?php

namespace Tests\Feature;

use App\Jobs\SendOrderConfirmation;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attrs = []): Product
    {
        return Product::factory()->create(array_merge(
            ['price_paise' => 5000, 'tax_percent' => 8, 'stock_on_hand' => 10],
            $attrs
        ));
    }

    public function test_creates_order_computes_totals_and_deducts_stock(): void
    {
        Queue::fake();
        $colgate = $this->product();                                        // ₹50 @ 8%
        $biscuit = $this->product(['price_paise' => 1000]);                 // ₹10 @ 8%

        $res = $this->postJson('/api/orders', [
            'email' => 'Thomas@Example.com',
            'name' => 'Thomas',
            'items' => [
                ['product_id' => $colgate->id, 'quantity' => 2],
                ['product_id' => $biscuit->id, 'quantity' => 5],
            ],
            'amount_tendered' => 250,
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.subtotal', '150.00')
            ->assertJsonPath('data.tax', '12.00')
            ->assertJsonPath('data.grand_total', '162.00')
            ->assertJsonPath('data.change_due', '88.00')
            ->assertJsonPath('data.customer.email', 'thomas@example.com');

        $this->assertSame(8, $colgate->fresh()->stock_on_hand);
        $this->assertSame(5, $biscuit->fresh()->stock_on_hand);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $colgate->id, 'change' => -2, 'stock_after' => 8]);
        Queue::assertPushed(SendOrderConfirmation::class);
    }

    public function test_rejects_order_when_stock_is_insufficient_and_changes_nothing(): void
    {
        Queue::fake();
        $ok = $this->product();
        $short = $this->product(['stock_on_hand' => 3]);

        $res = $this->postJson('/api/orders', [
            'email' => 'a@example.com',
            'name' => 'A',
            'items' => [
                ['product_id' => $ok->id, 'quantity' => 1],
                ['product_id' => $short->id, 'quantity' => 4],
            ],
        ]);

        $res->assertStatus(422)->assertJsonPath('shortages.0.available', 3);
        $this->assertSame(10, $ok->fresh()->stock_on_hand);   // rolled back, not partially applied
        $this->assertSame(3, $short->fresh()->stock_on_hand);
        $this->assertDatabaseCount('orders', 0);
        Queue::assertNothingPushed();
    }

    public function test_duplicate_lines_for_same_product_are_merged_before_stock_check(): void
    {
        $p = $this->product(['stock_on_hand' => 5]);

        $this->postJson('/api/orders', [
            'email' => 'a@example.com',
            'name' => 'A',
            'items' => [['product_id' => $p->id, 'quantity' => 3], ['product_id' => $p->id, 'quantity' => 3]],
        ])->assertStatus(422);
    }

    public function test_price_is_snapshotted_on_the_order_line(): void
    {
        $p = $this->product();
        $this->postJson('/api/orders', [
            'email' => 'a@example.com',
            'name' => 'A',
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
        ])->assertCreated();

        $p->update(['price_paise' => 9999]);

        $this->assertDatabaseHas('order_items', ['product_id' => $p->id, 'unit_price_paise' => 5000]);
    }

    public function test_new_customer_requires_a_name_but_existing_customer_does_not(): void
    {
        $p = $this->product();
        $items = [['product_id' => $p->id, 'quantity' => 1]];

        $this->postJson('/api/orders', ['email' => 'new@example.com', 'items' => $items])
            ->assertStatus(422)->assertJsonValidationErrors('name');

        Customer::factory()->create(['email' => 'old@example.com', 'name' => 'Old']);
        $this->postJson('/api/orders', ['email' => 'old@example.com', 'items' => $items])->assertCreated();
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_rejects_amount_tendered_below_grand_total(): void
    {
        $p = $this->product();
        $this->postJson('/api/orders', [
            'email' => 'a@example.com',
            'name' => 'A',
            'amount_tendered' => 10,
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('amount_tendered');
        $this->assertSame(10, $p->fresh()->stock_on_hand);
    }

    public function test_validates_items_payload(): void
    {
        $this->postJson('/api/orders', ['email' => 'a@example.com', 'name' => 'A', 'items' => []])
            ->assertStatus(422)->assertJsonValidationErrors('items');
        $this->postJson('/api/orders', ['email' => 'a@example.com', 'name' => 'A', 'items' => [['product_id' => 999, 'quantity' => 0]]])
            ->assertStatus(422)->assertJsonValidationErrors(['items.0.product_id', 'items.0.quantity']);
    }

    public function test_confirmation_job_logs_when_run(): void
    {
        \Illuminate\Support\Facades\Event::fake([\Illuminate\Mail\Events\MessageSent::class]);
        \Log::spy();
        $p = $this->product();
        $response = $this->postJson('/api/orders', [
            'email' => 'a@example.com',
            'name' => 'A',
            'items' => [['product_id' => $p->id, 'quantity' => 1]],
        ])->assertCreated();   // sync queue in tests runs the job immediately

        $this->getJson($response->json('data.receipt_url'))->assertOk()
            ->assertJsonPath('confirmation.simulated', true)
            ->assertJsonPath('confirmation.attachment', $response->json('data.number').'.pdf')
            ->assertJsonMissingPath('confirmation.to');
        \Log::shouldHaveReceived('info')->with('Order confirmation email sent', \Mockery::type('array'))->once();
        \Illuminate\Support\Facades\Event::assertDispatched(\Illuminate\Mail\Events\MessageSent::class, function ($event) {
            $file = $event->message->getAttachments()[0];
            return $event->message->getTo()[0]->getAddress() === 'a@example.com'
                && $file->getMediaSubtype() === 'pdf'
                && str_starts_with($file->getBody(), '%PDF-');
        });
    }

    public function test_receipt_shows_payment_and_downloads_a_signed_pdf(): void
    {
        Queue::fake();
        $product = $this->product();
        $response = $this->postJson('/api/orders', [
            'email' => 'cash@example.com', 'name' => 'Cash customer',
            'amount_tendered' => 120,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated();
        $order = $response->json('data.id');
        $url = \Illuminate\Support\Facades\URL::signedRoute('receipt.pdf', ['order' => $order]);
        $this->get($response->json('data.receipt_url'))->assertOk()->assertSee($url)
            ->assertSeeInOrder(['Subtotal', '₹100.00', 'Tax', '₹8.00', 'Grand total', '₹108.00',
                'Amount paid', '₹120.00', 'Balance to return', '₹12.00']);
        $pdf = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload($response->json('data.number').'.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->get("/receipts/$order/pdf")->assertForbidden();
        $this->get("/receipts/$order")->assertForbidden();
    }
}
