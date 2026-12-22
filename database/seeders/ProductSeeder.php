<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // Mirrors the wireframe: Colgate/Parle-G at 8% tax, plus a few low-stock items.
        $rows = [
            ['Colgate Toothpaste', 'COLG-100', 5000, 8, 60],
            ['Parle-G Biscuit',    'PARLE-G',  1000, 8, 120],
            ['Bread',              'BREAD-01', 4000, 5, 4],
            ['Milk 1L',            'MILK-1L',  6000, 5, 9],
            ['Eggs (12)',          'EGGS-12',  9000, 0, 2],
            ['Basmati Rice 5kg',   'RICE-5KG', 55000, 5, 40],
        ];

        foreach ($rows as [$name, $code, $price, $tax, $stock]) {
            Product::updateOrCreate(['code' => $code], [
                'name' => $name, 'price_paise' => $price, 'tax_percent' => $tax, 'stock_on_hand' => $stock,
            ]);
        }

        Product::factory()->count(6)->create();
    }
}
