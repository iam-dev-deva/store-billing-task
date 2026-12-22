<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        Customer::updateOrCreate(['email' => 'thomas@example.com'], ['name' => 'Thomas Mathew']);
        Customer::factory()->count(5)->create();
    }
}
