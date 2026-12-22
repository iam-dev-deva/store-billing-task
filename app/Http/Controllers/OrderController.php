<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request, OrderService $orders): JsonResponse
    {
        $order = $orders->create($request->payload());

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    /** GET /api/orders?email=... : a customer's order history, newest first. */
    public function index(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $customer = Customer::where('email', strtolower($request->query('email')))->first();
        if (!$customer) {
            return response()->json(['message' => 'No customer found for that email.'], 404);
        }

        $orders = $customer->orders()
            ->with(['customer', 'items.product'])
            ->latest('id')
            ->paginate(15);

        return OrderResource::collection($orders);
    }
}
