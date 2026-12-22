<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /** Used by the billing screen to auto-fill the name once an email is typed. */
    public function lookup(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        $customer = Customer::where('email', strtolower($request->query('email')))->first();

        return $customer
            ? response()->json(['name' => $customer->name, 'email' => $customer->email])
            : response()->json(['message' => 'Not found'], 404);
    }
}
