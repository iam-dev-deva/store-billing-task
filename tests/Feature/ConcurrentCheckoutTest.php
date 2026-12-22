<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrentCheckoutTest extends TestCase
{
    public function test_two_counters_share_one_unit_and_queue_one_confirmation(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'billing');
        $env = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => $file,
            'DB_URL' => '',
            'QUEUE_CONNECTION' => 'database',
            'LOG_CHANNEL' => 'stderr',
        ];
        $counters = [];

        try {
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => $file,
                'database.connections.sqlite.url' => null
            ]);
            DB::purge('sqlite');
            $this->artisan('migrate')->assertSuccessful();
            Product::factory()->create(['id' => 1, 'stock_on_hand' => 1]);
            Customer::factory()->create(['email' => 'counter@example.com']);

            $checkout = <<<'PHP'
                require 'vendor/autoload.php';
                $app = require 'bootstrap/app.php';
                $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
                $kernel->bootstrap();
                $request = Illuminate\Http\Request::create('/api/orders', 'POST', [
                    'email' => 'counter@example.com',
                    'items' => [['product_id' => 1, 'quantity' => 1]],
                ], [], [], ['HTTP_ACCEPT' => 'application/json']);
                echo "ready\n";
                $response = $kernel->handle($request);
                echo $response->getStatusCode();
                $kernel->terminate($request, $response);
                PHP;

            // Hold the writer until both independent PHP processes have booted.
            DB::transaction(function () use (&$counters, $checkout, $env) {
                for ($i = 0; $i < 2; $i++) {
                    $counter = new Process([PHP_BINARY, '-r', $checkout], base_path(), $env);
                    $counters[] = $counter;
                    $counter->start();
                }
                foreach ($counters as $counter) {
                    $this->assertTrue($counter->waitUntil(fn($type, $data) => str_contains($data, 'ready')), $counter->getErrorOutput());
                }
            });

            $statuses = [];
            foreach ($counters as $counter) {
                $this->assertSame(0, $counter->wait(), $counter->getErrorOutput());
                $statuses[] = trim(substr($counter->getOutput(), strlen("ready\n")));
            }
            $this->assertEqualsCanonicalizing(['201', '422'], $statuses);
            $this->assertSame(0, Product::findOrFail(1)->stock_on_hand);
            $this->assertDatabaseCount('orders', 1);
            $this->assertDatabaseCount('stock_movements', 1);
            $this->assertDatabaseCount('jobs', 1);

            $worker = new Process([PHP_BINARY, 'artisan', 'queue:work', 'database', '--once', '--sleep=0'], base_path(), $env);
            $worker->mustRun();
            $this->assertStringContainsString('Order confirmation email sent', $worker->getErrorOutput());
            $this->assertDatabaseCount('jobs', 0);
            $this->assertDatabaseCount('failed_jobs', 0);
        } finally {
            foreach ($counters as $counter) {
                $counter->stop();
            }
            DB::purge('sqlite');
            unlink($file);
        }
    }
}
