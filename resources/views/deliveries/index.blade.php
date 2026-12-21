@extends('layouts.app')
@section('title', 'Deliveries')
@section('content')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush

@if(auth()->user()->hasRole('owner','counter'))
<div id="newDelivery" class="flash ok" role="status" hidden>🔔 A customer just sent a new delivery request. <a href="{{ request()->fullUrl() }}">Refresh</a></div>
<script>
(function () {
  let last = {{ (int) $latestId }};
  setInterval(async () => {
    try {
      const r = await fetch('{{ route('deliveries.latest') }}', { headers: { Accept: 'application/json' } });
      if (r.ok && (await r.json()).latest > last) document.getElementById('newDelivery').hidden = false;
    } catch (e) {}
  }, 15000);
})();
</script>
@endif

<div class="card">
  <div class="toolbar">
    <h3 style="margin-top:0">Delivery map</h3>
    <small>
      <span style="color:#f59e0b">●</span> Pending
      <span style="color:#3b82f6">●</span> Approved
      <span style="color:#8b5cf6">●</span> Assigned
      <span style="color:#16a34a">●</span> Out for delivery
    </small>
  </div>
  <div id="deliveryMap" class="map" role="region" aria-label="Map of active deliveries"></div>
  <p id="mapEmpty" class="empty" hidden>No active deliveries have a map pin yet.</p>
</div>

@if(auth()->user()->hasRole('owner','counter'))
<div class="card"><h3 style="margin-top:0">New delivery request <small>(staff-entered requests are approved straight away)</small></h3>
@if($customers->isEmpty() || $products->isEmpty())
  <div class="empty">@if($customers->isEmpty())Add a <a href="{{ route('customers.create') }}">customer</a> first. @endif @if($products->isEmpty())No active products are available. @endif</div>
@else
<form method="post" action="{{ route('deliveries.store') }}" class="grid">@csrf
  <div><label for="d_customer">Customer</label><select id="d_customer" name="customer_id">@foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->customer_name }}</option>@endforeach</select></div>
  <div><label for="d_product">Product</label><select id="d_product" name="product_id">@foreach($products as $p)<option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->product_name }}</option>@endforeach</select></div>
  <div><label for="d_qty">Quantity</label><input id="d_qty" type="number" min="1" max="500" name="quantity" value="{{ old('quantity', 1) }}" required></div>
  <div><label for="d_addr">Address</label><input id="d_addr" name="delivery_address" value="{{ old('delivery_address') }}" maxlength="255" required></div>
  <div><label for="d_date">Preferred date</label><input id="d_date" type="date" name="preferred_date" min="{{ today()->toDateString() }}" value="{{ old('preferred_date', today()->toDateString()) }}" required></div>
  <div><label for="d_time">Preferred time</label><input id="d_time" type="time" name="preferred_time" value="{{ old('preferred_time') }}"></div>
  <div><label for="d_rem">Remarks <small>(optional)</small></label><input id="d_rem" name="remarks" value="{{ old('remarks') }}" maxlength="255"></div>

  <div style="grid-column:1/-1">
    <label>Pin the customer's location <small>(click the map, optional but helps the rider)</small></label>
    <div id="pickMap" class="map" style="height:320px"></div>
    <input type="hidden" name="latitude" id="d_lat" value="{{ old('latitude') }}">
    <input type="hidden" name="longitude" id="d_lng" value="{{ old('longitude') }}">
    <p style="margin:.5rem 0 0"><span id="pinText">No pin set.</span> <button type="button" class="alt sm" id="clearPin">Clear pin</button></p>
  </div>

  <div style="align-self:end"><button>Save request</button></div>
</form>
@endif
</div>
@endif
<div class="card"><h3 style="margin-top:0">Orders and deliveries</h3>
<form method="get" class="inline" style="margin-bottom:.6rem"><select name="status" aria-label="Status"><option value="">All statuses</option>
  @foreach(['Pending','Approved','Rejected','Assigned','Out for Delivery','Delivered','Cancelled'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select><button class="alt">Filter</button></form>
<table><tr><th>#</th><th>Customer</th><th>Order</th><th>When</th><th>Status</th><th>Action</th></tr>
@forelse($deliveries as $d)
<tr><td>{{ $d->id }}</td>
<td>{{ $d->customer->customer_name }}<br><small>{{ $d->delivery_address }}</small>@if($d->remarks)<br><small>Note: {{ $d->remarks }}</small>@endif
@if($d->latitude && $d->longitude)<br><small><a href="https://www.google.com/maps/dir/?api=1&destination={{ $d->latitude }},{{ $d->longitude }}" target="_blank" rel="noopener">📍 Navigate</a></small>@endif</td>
<td>{{ $d->quantity }} × {{ $d->product->product_name }}</td>
<td>{{ $d->preferred_date->format('M j') }} {{ \Illuminate\Support\Str::limit((string) $d->preferred_time, 5, '') }}</td>
<td><span class="badge {{ $d->status === 'Delivered' ? 'good' : (in_array($d->status, ['Cancelled', 'Rejected']) ? 'warn' : '') }}">{{ $d->status }}</span>@if($d->status === 'Rejected' && $d->decision_note)<br><small>Reason: {{ $d->decision_note }}</small>@endif
@if($d->rider)<br><small>{{ $d->rider->full_name }}</small>@endif
@if($d->sale_id && auth()->user()->hasRole('owner','counter'))<br><small><a href="{{ route('sales.show', $d->sale_id) }}">Sale #{{ $d->sale_id }}</a></small>@endif</td>
<td><div class="actions">
@if(auth()->user()->hasRole('owner','counter') && $d->status === 'Pending')
  <form method="post" action="{{ route('deliveries.approve', $d) }}">@csrf<button>Approve</button></form>
  <form method="post" action="{{ route('deliveries.reject', $d) }}" class="inline">@csrf<input name="decision_note" maxlength="255" placeholder="Reason for rejecting" aria-label="Reason for rejecting order {{ $d->id }}" required><button class="danger">Reject</button></form>
@endif
@if(auth()->user()->hasRole('owner','counter') && $d->status === 'Approved')
  @if($riders->isEmpty())<small>No active riders. <a href="{{ route('users.create') }}">Add one</a>.</small>@else
  <form method="post" action="{{ route('deliveries.assign', $d) }}" class="inline">@csrf<select name="assigned_to" aria-label="Rider">@foreach($riders as $r)<option value="{{ $r->id }}">{{ $r->full_name }}</option>@endforeach</select><button>Assign</button></form>@endif
@endif
@if(auth()->user()->hasRole('owner','delivery') && in_array($d->status, ['Assigned','Out for Delivery']))
  <form method="post" action="{{ route('deliveries.status', $d) }}">@csrf
    <input type="hidden" name="status" value="{{ $d->status === 'Assigned' ? 'Out for Delivery' : 'Delivered' }}">
    <button>{{ $d->status === 'Assigned' ? 'Start delivery' : 'Mark delivered' }}</button></form>
@endif
@if(auth()->user()->role === 'owner' && in_array($d->status, ['Pending','Approved','Assigned']))
  <form method="post" action="{{ route('deliveries.status', $d) }}" onsubmit="return confirm('Cancel delivery #{{ $d->id }}?')">@csrf
    <input type="hidden" name="status" value="Cancelled"><button class="danger">Cancel</button></form>
@endif
</div></td></tr>
@empty<tr><td colspan="6" class="empty">{{ request('status') ? 'No deliveries with this status.' : (auth()->user()->role === 'delivery' ? 'No deliveries are assigned to you right now.' : 'No delivery requests yet.') }}</td></tr>@endforelse</table>
{{ $deliveries->links() }}</div>

@push('scripts')
<script>
(function () {
  const DAVAO = [7.0731, 125.6128];
  const tiles = 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png';
  const attr = '&copy; OpenStreetMap contributors &copy; CARTO';
  const colors = { 'Pending': '#f59e0b', 'Approved': '#3b82f6', 'Assigned': '#8b5cf6', 'Out for Delivery': '#16a34a' };
  const dot = c => L.divIcon({
    className: '',
    html: '<span style="display:block;width:22px;height:22px;border-radius:50%;background:' + c + ';border:3px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.5)"></span>',
    iconSize: [22, 22], iconAnchor: [11, 11], popupAnchor: [0, -12]
  });

  // ---- Delivery map (all roles) ----
  const points = @json($mapPoints);
  const map = L.map('deliveryMap').setView(DAVAO, 12);
  L.tileLayer(tiles, { maxZoom: 19, attribution: attr, referrerPolicy: 'strict-origin-when-cross-origin' }).addTo(map);

  if (!points.length) document.getElementById('mapEmpty').hidden = false;

  const bounds = [];
  points.forEach(p => {
    const box = document.createElement('div');
    const title = document.createElement('b');
    title.textContent = '#' + p.id + ' ' + p.customer;
    const addr = document.createElement('div');
    addr.textContent = p.address;
    const st = document.createElement('div');
    st.textContent = p.status;
    const nav = document.createElement('a');
    nav.href = 'https://www.google.com/maps/dir/?api=1&destination=' + p.lat + ',' + p.lng;
    nav.target = '_blank';
    nav.rel = 'noopener';
    nav.textContent = 'Navigate';
    box.append(title, addr, st, nav);
    L.marker([p.lat, p.lng], { icon: dot(colors[p.status] || '#64748b') }).addTo(map).bindPopup(box);
    bounds.push([p.lat, p.lng]);
  });
  if (bounds.length) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });

  // ---- Pin picker (owner and counter form) ----
  const pick = document.getElementById('pickMap');
  if (!pick) return;

  const lat = document.getElementById('d_lat');
  const lng = document.getElementById('d_lng');
  const text = document.getElementById('pinText');
  const pm = L.map('pickMap').setView(DAVAO, 12);
  L.tileLayer(tiles, { maxZoom: 19, attribution: attr, referrerPolicy: 'strict-origin-when-cross-origin' }).addTo(pm);
  let marker = null;

  function setPin(a, b) {
    if (marker) marker.setLatLng([a, b]); else marker = L.marker([a, b]).addTo(pm);
    lat.value = a.toFixed(7);
    lng.value = b.toFixed(7);
    text.textContent = 'Pin set (' + a.toFixed(5) + ', ' + b.toFixed(5) + ').';
  }

  pm.on('click', e => setPin(e.latlng.lat, e.latlng.lng));

  document.getElementById('clearPin').addEventListener('click', () => {
    if (marker) { pm.removeLayer(marker); marker = null; }
    lat.value = ''; lng.value = '';
    text.textContent = 'No pin set.';
  });

  if (lat.value && lng.value) {
    setPin(parseFloat(lat.value), parseFloat(lng.value));
    pm.setView([parseFloat(lat.value), parseFloat(lng.value)], 16);
  }
})();
</script>
@endpush
@endsection