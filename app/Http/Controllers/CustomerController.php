<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DeliveryRequest;
use App\Models\Product;
use App\Services\DeliveryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    private const OPEN = ['Pending', 'Assigned', 'Out for Delivery'];

    private function customer(Request $request): Customer
    {
        return Customer::where('user_id', $request->user()->id)->firstOrFail();
    }

    public function index(Request $request)
    {
        $customer = $this->customer($request);

        return view('customer.dashboard', [
            'customer'   => $customer,
            'products'   => Product::where('is_active', true)->orderBy('category')->orderBy('product_name')->get(),
            'deliveries' => $customer->deliveries()->with('product', 'rider')->latest()->paginate(10),
            'openCount'  => $customer->deliveries()->whereIn('status', self::OPEN)->count(),
            'doneCount'  => $customer->deliveries()->where('status', 'Delivered')->count(),
        ]);
    }

    public function store(Request $request)
    {
        $customer = $this->customer($request);

        $data = $request->validate([
            'product_id'       => ['required', Rule::exists('products', 'id')->where('is_active', true)],
            'quantity'         => ['required', 'integer', 'min:1', 'max:500'],
            'delivery_address' => ['required', 'string', 'min:5', 'max:255'],
            'preferred_date'   => ['required', 'date', 'after_or_equal:today'],
            'preferred_time'   => ['nullable', 'date_format:H:i'],
            'remarks'          => ['nullable', 'string', 'max:255'],
        ], [
            'product_id.exists'             => 'That product is no longer available.',
            'quantity.*'                    => 'Quantity must be a whole number from 1 to 500.',
            'preferred_date.after_or_equal' => 'The delivery date cannot be in the past.',
        ]);

        // Starts as Pending, which is what the staff Deliveries page lists for assigning a rider.
        DeliveryRequest::create($data + ['customer_id' => $customer->id, 'source' => 'Customer']);

        return back()->with('ok', 'Request sent! Our staff will assign a rider shortly.');
    }

    public function cancel(Request $request, DeliveryRequest $delivery, DeliveryService $service)
    {
        $customer = $this->customer($request);
        abort_unless($delivery->customer_id === $customer->id, 404);

        if ($delivery->status !== 'Pending') {
            return back()->withErrors(['status' => "Delivery #{$delivery->id} is already {$delivery->status}. Please call the station to change it."]);
        }

        $service->updateStatus($delivery, 'Cancelled', $request->user());

        return back()->with('ok', "Delivery #{$delivery->id} cancelled.");
    }
}