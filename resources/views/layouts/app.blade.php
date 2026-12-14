<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'AquaTrack') - AquaTrack</title>
<script>document.documentElement.classList.add('js')</script>
@include('layouts._favicon')
@include('layouts._styles')
</head>
<body>
@php
  $role = auth()->user()?->role;
  $roleLabel = ['owner' => 'Admin', 'counter' => 'Staff', 'delivery' => 'Rider'][$role] ?? '';
  $on = fn (...$r) => request()->routeIs(...$r) ? 'aria-current=page' : '';
@endphp
<a class="skip" href="#main">Skip to content</a>
<header class="top"><div class="top-in">
  <a class="brand" href="{{ auth()->check() ? route('home') : route('login') }}">
    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5c-.3 0-.6.2-.8.4C9 5.3 5 9.6 5 14a7 7 0 0 0 14 0c0-4.4-4-8.7-6.2-11.1-.2-.2-.5-.4-.8-.4z"/></svg>AquaTrack
  </a>
  @auth
  <nav class="main" id="mainnav" aria-label="Main">
    @if($role === 'owner')<a href="{{ route('dashboard') }}" {!! $on('dashboard') !!}>Dashboard</a>@endif
    @if(in_array($role, ['owner', 'counter']))
      <a href="{{ route('sales.create') }}" {!! $on('sales.create') !!}>New sale</a>
      <a href="{{ route('sales.index') }}" {!! $on('sales.index', 'sales.show') !!}>Sales</a>
    @endif
    <a href="{{ route('deliveries.index') }}" {!! $on('deliveries.*') !!}>Deliveries</a>
    @if(in_array($role, ['owner', 'counter']))
      <a href="{{ route('customers.index') }}" {!! $on('customers.*') !!}>Customers</a>
      <a href="{{ route('inventory.index') }}" {!! $on('inventory.*', 'items.*') !!}>Inventory</a>
    @endif
    @if($role === 'owner')
      <a href="{{ route('products.index') }}" {!! $on('products.*') !!}>Products</a>
      <a href="{{ route('reports.index') }}" {!! $on('reports.*') !!}>Reports</a>
      <a href="{{ route('users.index') }}" {!! $on('users.*') !!}>Users</a>
    @endif
  </nav>
  <div class="userbox">
    @if(in_array($role, ['owner', 'counter']))@include('partials.store-toggle')@endif
    <span class="who"><b>{{ auth()->user()->full_name }}</b><small>{{ $roleLabel }}</small></span>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="alt">Log out</button></form>
  </div>
  <button type="button" class="alt menu-btn sm" id="menuBtn" aria-expanded="false" aria-controls="mainnav">Menu</button>
  @endauth
</div></header>
<main id="main">
  @if(session('ok'))<div class="flash ok" role="status">{{ session('ok') }}</div>@endif
  @if($errors->any())<div class="flash err" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @yield('content')
</main>
@if(in_array($role, ['owner', 'counter']) || request()->routeIs('staff.preview'))
<script src="{{ asset('js/aquatrack-store.js') }}"></script>
<script>
// Open / Closed button (customers see this status on their page).
(function () {
  const b = document.getElementById('storeToggle'); if (!b || !window.AquaStore) return;
  const paint = () => {
    const open = AquaStore.getStatus().open;
    b.textContent = open ? '● Store OPEN' : '● Store CLOSED';
    b.classList.toggle('is-open', open); b.classList.toggle('is-closed', !open);
    b.setAttribute('aria-pressed', open);
  };
  b.addEventListener('click', () => AquaStore.setStatus(!AquaStore.getStatus().open));
  AquaStore.subscribe(paint); paint();
})();
// Live customer requests panel (only on pages that include partials.live-requests).
(function () {
  const rows = document.getElementById('liveRows'); if (!rows || !window.AquaStore) return;
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const cls = { New: 'warn', Accepted: 'good', 'On the way': 'good', Done: 'good', Declined: '' };
  const toast = document.getElementById('liveToast'), count = document.getElementById('newCount');
  let known = new Set(AquaStore.getRequests().map(r => r.id));

  function paint() {
    const list = AquaStore.getRequests();
    const fresh = list.filter(r => r.status === 'New').length;
    count.hidden = !fresh; count.textContent = fresh + ' new';
    document.title = (fresh ? '(' + fresh + ') ' : '') + document.title.replace(/^\(\d+\) /, '');
    rows.innerHTML = list.length ? list.map(r => `<tr>
      <td><b>${esc(r.name)}</b><br><small>${esc(r.phone)}<br>${esc(r.address)}</small>${r.note ? '<br><small>Note: ' + esc(r.note) + '</small>' : ''}</td>
      <td>${esc(r.gallons)} gallon(s)</td>
      <td>${new Date(r.createdAt).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}</td>
      <td><span class="badge ${cls[r.status] ?? ''}">${esc(r.status)}</span></td>
      <td><div class="actions">
        ${r.status === 'New' ? `<button data-id="${r.id}" data-s="Accepted">Accept</button><button data-id="${r.id}" data-s="Declined" class="danger">Decline</button>` : ''}
        ${r.status === 'Accepted' ? `<button data-id="${r.id}" data-s="On the way">On the way</button>` : ''}
        ${r.status === 'On the way' ? `<button data-id="${r.id}" data-s="Done">Mark done</button>` : ''}
      </div></td></tr>`).join('') : '<tr><td colspan="5" class="empty">No customer requests yet.</td></tr>';

    const added = list.filter(r => !known.has(r.id));
    if (added.length) {
      toast.textContent = '🔔 New delivery request from ' + added[0].name + ' (' + added[0].gallons + ' gallon/s)';
      toast.hidden = false; setTimeout(() => toast.hidden = true, 6000);
    }
    known = new Set(list.map(r => r.id));
  }
  rows.addEventListener('click', e => { const b = e.target.closest('button[data-id]'); if (b) AquaStore.updateRequest(b.dataset.id, b.dataset.s); });
  document.getElementById('clearDone').addEventListener('click', () => AquaStore.clearFinished());
  AquaStore.subscribe(paint); paint();
})();
</script>
@endif
<script>
// Phone menu: the navigation opens and closes from the Menu button.
(function () {
  const b = document.getElementById('menuBtn'), n = document.getElementById('mainnav');
  if (b && n) b.addEventListener('click', () => b.setAttribute('aria-expanded', n.classList.toggle('open')));
})();
// Loading state: after the first click the button is disabled and says "Please wait...", so a double click cannot post twice.
document.addEventListener('submit', e => {
  if (e.defaultPrevented) return;
  const b = e.target.querySelector('button:not([type=button])');
  if (b) setTimeout(() => { b.dataset.label = b.textContent; b.textContent = 'Please wait…'; b.disabled = true; }, 0);
});
// Coming back with the browser's Back button restores the buttons.
window.addEventListener('pageshow', () => document.querySelectorAll('button[data-label]').forEach(b => { b.textContent = b.dataset.label; b.disabled = false; }));
</script>
</body>
</html>
