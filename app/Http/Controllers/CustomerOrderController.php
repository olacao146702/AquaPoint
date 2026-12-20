<?php

namespace App\Http\Controllers;

use App\Models\DeliveryRequest;
use App\Models\Product;
use App\Models\StoreStatus;
use App\Services\DeliveryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerOrderController extends Controller
{
    public function create(Request $request)
    {
        return view('customer.order', [
            'open'     => StoreStatus::isOpen(),
            'products' => Product::where('is_active', true)->orderBy('product_name')->get(),
            'orders'   => DeliveryRequest::with('product')->where('customer_id', $this->customer($request)->id)->latest()->limit(10)->get(),
            'customer' => $this->customer($request),
        ]);
    }

    /** Step 3 of the main flow: show items, address, date and total before the order is placed. */
    public function review(Request $request)
    {
        if (! StoreStatus::isOpen()) {
            return redirect()->route('customer.order')->withErrors(['store' => 'Sorry, the store is closed right now. Please order again when it is open.']);
        }

        $data = $this->validated($request);
        $product = Product::findOrFail($data['product_id']);

        return view('customer.confirm', [
            'data' => $data, 'product' => $product, 'total' => round($product->unit_price * $data['quantity'], 2),
        ]);
    }

    public function store(Request $request, DeliveryService $service)
    {
        // Everything is validated again here: the confirmation page's fields can be edited by the browser.
        $data = $this->validated($request);
        $order = $service->place($this->customer($request)->id, $data);

        return redirect()->route('customer.order')->with('ok', "Order #{$order->id} sent. We will confirm it shortly.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'product_id'       => ['required', Rule::exists('products', 'id')->where('is_active', true)],
            'quantity'         => ['required', 'integer', 'min:1', 'max:500'],
            'delivery_address' => ['required', 'string', 'min:5', 'max:255'],
            'preferred_date'   => ['required', 'date', 'after_or_equal:today'],
            'remarks'          => ['nullable', 'string', 'max:255'],
        ], [
            'product_id.required'           => 'Choose a product.',
            'product_id.exists'             => 'The selected product is no longer available.',
            'quantity.*'                    => 'Quantity must be a whole number from 1 to 500.',
            'delivery_address.required'     => 'Enter the delivery address.',
            'delivery_address.min'          => 'The delivery address is too short.',
            'preferred_date.required'       => 'Choose a delivery date.',
            'preferred_date.after_or_equal' => 'The delivery date cannot be in the past.',
        ]);
    }

    private function customer(Request $request)
{
    return $request->user()->customer ?? abort(403);
}
}
