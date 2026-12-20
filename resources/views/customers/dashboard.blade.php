@extends('layouts.app')
@section('title', 'My deliveries')
@section('content')
<div class="grid">
  <div class="card stat"><span>Active requests</span><b>{{ $openCount }}</b></div>
  <div class="card stat"><span>Delivered so far</span><b>{{ $doneCount }}</b></div>
  <div class="card stat"><span>Hello</span><b>{{ \Illuminate\Support\Str::words($customer->customer_name, 1, '') }}</b></div>
</div>

<div class="card"><h3 style="margin-top:0">Request a water delivery</h3>
@if($products->isEmpty())
  <div class="empty">No products are available right now. Please check back later.</div>
@else
<form method="post" action="{{ route('portal.store') }}" class="grid">@csrf
  <div><label for="p_product">What do you need?</label>
    <select id="p_product" name="product_id">@foreach($products as $p)<option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->product_name }} — ₱{{ number_format($p->unit_price, 2) }}</option>@endforeach</select></div>
  <div><label for="p_qty">Quantity</label><input id="p_qty" type="number" min="1" max="500" name="quantity" value="{{ old('quantity', 1) }}" required></div>
  <div><label for="p_addr">Delivery address</label><input id="p_addr" name="delivery_address" value="{{ old('delivery_address', $customer->address) }}" maxlength="255" required></div>
  <div><label for="p_date">Preferred date</label><input id="p_date" type="date" name="preferred_date" min="{{ today()->toDateString() }}" value="{{ old('preferred_date', today()->toDateString()) }}" required></div>
  <div><label for="p_time">Preferred time <small>(optional)</small></label><input id="p_time" type="time" name="preferred_time" value="{{ old('preferred_time') }}"></div>
  <div><label for="p_rem">Note <small>(optional)</small></label><input id="p_rem" name="remarks" value="{{ old('remarks') }}" maxlength="255"></div>
  <div style="align-self:end"><button>Send request</button></div>
</form>
@endif
</div>

<div class="card"><h3 style="margin-top:0">My requests</h3>
<table><tr><th>#</th><th>Order</th><th>When</th><th>Status</th><th>Action</th></tr>
@forelse($deliveries as $d)
<tr><td>{{ $d->id }}</td>
<td>{{ $d->quantity }} × {{ $d->product->product_name }}<br><small>{{ $d->delivery_address }}</small></td>
<td>{{ $d->preferred_date->format('M j') }} {{ \Illuminate\Support\Str::limit((string) $d->preferred_time, 5, '') }}</td>
<td><span class="badge {{ $d->status === 'Delivered' ? 'good' : ($d->status === 'Cancelled' ? 'warn' : '') }}">{{ $d->status }}</span>@if($d->rider && in_array($d->status, ['Assigned','Out for Delivery']))<br><small>Rider: {{ $d->rider->full_name }}</small>@endif</td>
<td>@if($d->status === 'Pending')
  <form method="post" action="{{ route('portal.cancel', $d) }}" onsubmit="return confirm('Cancel request #{{ $d->id }}?')">@csrf<button class="danger">Cancel</button></form>
@endif</td></tr>
@empty<tr><td colspan="5" class="empty">You have not requested a delivery yet.</td></tr>@endforelse</table>
{{ $deliveries->links() }}</div>

<script>setTimeout(() => { if (!document.querySelector('form:focus-within')) location.reload(); }, 20000);</script>
@endsection@extends('layouts.app')
@section('title', 'My deliveries')
@section('content')
<div class="grid">
  <div class="card stat"><span>Active requests</span><b>{{ $openCount }}</b></div>
  <div class="card stat"><span>Delivered so far</span><b>{{ $doneCount }}</b></div>
  <div class="card stat"><span>Hello</span><b>{{ \Illuminate\Support\Str::words($customer->customer_name, 1, '') }}</b></div>
</div>

<div class="card"><h3 style="margin-top:0">Request a water delivery</h3>
@if($products->isEmpty())
  <div class="empty">No products are available right now. Please check back later.</div>
@else
<form method="post" action="{{ route('portal.store') }}" class="grid">@csrf
  <div><label for="p_product">What do you need?</label>
    <select id="p_product" name="product_id">@foreach($products as $p)<option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->product_name }} — ₱{{ number_format($p->unit_price, 2) }}</option>@endforeach</select></div>
  <div><label for="p_qty">Quantity</label><input id="p_qty" type="number" min="1" max="500" name="quantity" value="{{ old('quantity', 1) }}" required></div>
  <div><label for="p_addr">Delivery address</label><input id="p_addr" name="delivery_address" value="{{ old('delivery_address', $customer->address) }}" maxlength="255" required></div>
  <div><label for="p_date">Preferred date</label><input id="p_date" type="date" name="preferred_date" min="{{ today()->toDateString() }}" value="{{ old('preferred_date', today()->toDateString()) }}" required></div>
  <div><label for="p_time">Preferred time <small>(optional)</small></label><input id="p_time" type="time" name="preferred_time" value="{{ old('preferred_time') }}"></div>
  <div><label for="p_rem">Note <small>(optional)</small></label><input id="p_rem" name="remarks" value="{{ old('remarks') }}" maxlength="255"></div>
  <div style="align-self:end"><button>Send request</button></div>
</form>
@endif
</div>

<div class="card"><h3 style="margin-top:0">My requests</h3>
<table><tr><th>#</th><th>Order</th><th>When</th><th>Status</th><th>Action</th></tr>
@forelse($deliveries as $d)
<tr><td>{{ $d->id }}</td>
<td>{{ $d->quantity }} × {{ $d->product->product_name }}<br><small>{{ $d->delivery_address }}</small></td>
<td>{{ $d->preferred_date->format('M j') }} {{ \Illuminate\Support\Str::limit((string) $d->preferred_time, 5, '') }}</td>
<td><span class="badge {{ $d->status === 'Delivered' ? 'good' : ($d->status === 'Cancelled' ? 'warn' : '') }}">{{ $d->status }}</span>@if($d->rider && in_array($d->status, ['Assigned','Out for Delivery']))<br><small>Rider: {{ $d->rider->full_name }}</small>@endif</td>
<td>@if($d->status === 'Pending')
  <form method="post" action="{{ route('portal.cancel', $d) }}" onsubmit="return confirm('Cancel request #{{ $d->id }}?')">@csrf<button class="danger">Cancel</button></form>
@endif</td></tr>
@empty<tr><td colspan="5" class="empty">You have not requested a delivery yet.</td></tr>@endforelse</table>
{{ $deliveries->links() }}</div>

<script>setTimeout(() => { if (!document.querySelector('form:focus-within')) location.reload(); }, 20000);</script>
@endsection