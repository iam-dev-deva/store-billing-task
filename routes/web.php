<?php

use App\Jobs\SendOrderConfirmation;
use App\Models\Customer;
use Illuminate\Support\Facades\Cache;
use App\Models\Order;
use App\Services\ReceiptPdf;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'billing')->name('billing');

Route::middleware('signed')->group(function () {
    Route::get('/receipts/{order}', function (Request $request, Order $order) {
        if ($request->wantsJson()) {
            return response()->json([
                'confirmation' => Cache::get(SendOrderConfirmation::statusKey($order)),
            ])->header('Cache-Control', 'private, no-store');
        }
        return response()->view('receipt', [
            'order' => $order->load('customer', 'items.product'),
        ])->header('Cache-Control', 'private, no-store');
    })->name('receipt');

    Route::get('/receipts/{order}/pdf', function (Order $order, ReceiptPdf $pdf) {
        return response($pdf->render($order), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$order->number.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    })->name('receipt.pdf');
});

Route::get('/orders', function (Request $request) {
    $request->validate(['email' => 'sometimes|required|email:rfc|max:255']);
    $email = strtolower($request->input('email', ''));
    $customer = $email ? Customer::where('email', $email)->first() : null;
    $orders = $customer?->orders()->with('items.product')->latest('id')->paginate(15)->withQueryString();

    return view('history', compact('email', 'customer', 'orders'));
})->name('history');

Route::get('/products', fn() => view('products', [
    'products' => Product::orderBy('name')->get(),
    'threshold' => null,
]))->name('products');

Route::get('/low-stock', function (Request $request) {
    $request->validate(['threshold' => 'sometimes|required|integer|min:1']);
    $threshold = $request->integer('threshold', config('inventory.low_stock_threshold'));

    return view('products', [
        'products' => Product::lowStock($threshold)->orderBy('stock_on_hand')->get(),
        'threshold' => $threshold,
    ]);
})->name('low-stock');
