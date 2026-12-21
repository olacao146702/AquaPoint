<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DeliveryRequest;
use App\Models\Product;
use App\Models\User;
use App\Services\DeliveryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeliveryController extends Controller
{
    private const STATUSES = ['Pending', 'Approved', 'Rejected', 'Assigned', 'Out for Delivery', 'Delivered', 'Cancelled'];

    public function index(Request $request)
    {
        $q = DeliveryRequest::with('customer', 'product', 'rider')->latest();

        // Riders only ever see their own assignments.
        if ($request->user()->role === 'delivery') {
            $q->where('assigned_to', $request->user()->id);
        }

        // Ignore unknown status values.
        if (in_array($request->query('status'), self::STATUSES, true)) {
            $q->where('status', $request->query('status'));
        }

        // Pins for the map: active deliveries that have a location (riders: their own only).
        $mapQuery = DeliveryRequest::with('customer')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereIn('status', ['Pending', 'Approved', 'Assigned', 'Out for Delivery']);

        if ($request->user()->role === 'delivery') {
            $mapQuery->where('assigned_to', $request->user()->id);
        }

        $mapPoints = $mapQuery->get()->map(fn ($d) => [
            'id'       => $d->id,
            'lat'      => (float) $d->latitude,
            'lng'      => (float) $d->longitude,
            'status'   => $d->status,
            'customer' => $d->customer->customer_name,
            'address'  => $d->delivery_address,
        ])->values();

        return view('deliveries.index', [
            'deliveries' => $q->paginate(20)->withQueryString(),
            'riders'     => User::where('role', 'delivery')->where('status', 'Active')->get(),
            'customers'  => Customer::orderBy('customer_name')->get(),
            'products'   => Product::where('is_active', true)->get(),
            'latestId'   => DeliveryRequest::max('id') ?? 0,
            'mapPoints'  => $mapPoints,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id'      => ['required', 'exists:customers,id'],
            'product_id'       => ['required', Rule::exists('products', 'id')->where('is_active', true)],
            'quantity'         => ['required', 'integer', 'min:1', 'max:500'],
            'delivery_address' => ['required', 'string', 'min:5', 'max:255'],
            'latitude'         => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'        => ['nullable', 'numeric', 'between:-180,180'],
            'preferred_date'   => ['required', 'date', 'after_or_equal:today'],
            'preferred_time'   => ['nullable', 'date_format:H:i'],
            'remarks'          => ['nullable', 'string', 'max:255'],
        ], [
            'customer_id.required'          => 'Choose a customer.',
            'product_id.exists'             => 'The selected product is no longer available.',
            'quantity.*'                    => 'Quantity must be a whole number from 1 to 500.',
            'delivery_address.required'     => 'Enter the delivery address.',
            'delivery_address.min'          => 'The delivery address is too short.',
            'latitude.*'                    => 'The map pin is not valid. Click the map again.',
            'longitude.*'                   => 'The map pin is not valid. Click the map again.',
            'preferred_date.required'       => 'Choose a delivery date.',
            'preferred_date.after_or_equal' => 'The delivery date cannot be in the past.',
            'preferred_time.date_format'    => 'Enter the time like 14:30.',
        ]);

        DeliveryRequest::create($data + [
            'status' => 'Approved',
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        return back()->with('ok', 'Delivery request saved.');
    }

    public function approve(Request $request, DeliveryRequest $delivery, DeliveryService $service)
    {
        $service->approve($delivery, $request->user());

        return back()->with('ok', "Order #{$delivery->id} approved.");
    }

    public function reject(Request $request, DeliveryRequest $delivery, DeliveryService $service)
    {
        $reason = $request->validate([
            'decision_note' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'decision_note.*' => 'Enter a short reason for rejecting the order (3 to 255 characters).',
        ])['decision_note'];

        $service->reject($delivery, $request->user(), $reason);

        return back()->with('ok', "Order #{$delivery->id} rejected.");
    }

    public function assign(Request $request, DeliveryRequest $delivery, DeliveryService $service)
    {
        $riderId = $request->validate([
            'assigned_to' => ['required', Rule::exists('users', 'id')->where('role', 'delivery')->where('status', 'Active')],
        ], [
            'assigned_to.required' => 'Choose a rider first.',
            'assigned_to.exists'   => 'Choose an active delivery rider.',
        ])['assigned_to'];

        $rider = User::findOrFail($riderId);
        $service->assign($delivery, $rider);

        return back()->with('ok', "Assigned to {$rider->full_name}.");
    }

    public function status(Request $request, DeliveryRequest $delivery, DeliveryService $service)
    {
        $user = $request->user();

        abort_if($user->role === 'delivery' && $delivery->assigned_to !== $user->id, 403);

        $status = $request->validate([
            'status' => ['required', 'in:Out for Delivery,Delivered,Cancelled'],
        ], [
            'status.*' => 'That is not a valid delivery status.',
        ])['status'];

        abort_if($user->role === 'delivery' && $status === 'Cancelled', 403);

        $service->updateStatus($delivery, $status, $user);

        return back()->with('ok', "Delivery #{$delivery->id} marked {$status}.");
    }
}