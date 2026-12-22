<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        return ProductResource::collection(Product::orderBy('name')->get());
    }

    /** GET /api/products/low-stock?threshold=10 (defaults to config('inventory.low_stock_threshold')). */
    public function lowStock(Request $request)
    {
        $request->validate(['threshold' => ['nullable', 'integer', 'min:1']]);
        $threshold = (int) ($request->query('threshold') ?? config('inventory.low_stock_threshold'));

        return ProductResource::collection(
            Product::lowStock($threshold)->orderBy('stock_on_hand')->get()
        )->additional(['threshold' => $threshold]);
    }
}
