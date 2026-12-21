<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'AquaPoint') - AquaPoint</title>
<script>document.documentElement.classList.add('js')</script>
@include('layouts._favicon')
@include('layouts._styles')
<style>
  html { font-size: 18px; }
  body { font-size: 1rem; line-height: 1.6; color: #0f172a; }
  table th, table td { font-size: 1rem; padding: 14px 12px; }
  table th { font-size: .85rem; }
  input, select, textarea, button, .btn, label { font-size: 1rem; }
  nav.main a, .badge, .who small { font-size: 1rem; }
  small, .empty, .muted { font-size: .95rem; }
  h1 { font-size: 2rem; }
  h2 { font-size: 1.6rem; }
  h3 { font-size: 1.3rem; }
  .stat b { font-size: 2rem; }
  .map { height: 420px; width: 100%; border-radius: 12px; border: 1px solid #cbd5e1; }
</style>
@stack('head')
</head>
<body>
@php
  $role = auth()->user()?->role;
  $pendingCount = in_array($role, ['owner', 'counter']) ? \App\Models\DeliveryRequest::where('status', 'Pending')->count() : 0;
  $roleLabel = ['owner' => 'Admin', 'counter' => 'Staff', 'delivery' => 'Rider', 'customer' => 'Customer'][$role] ?? '';
  $on = fn (...$r) => request()->routeIs(...$r) ? 'aria-current=page' : '';
@endphp

<a class="skip" href="#main">Skip to content</a>

<header class="top">
  <div class="top-in">
    <a class="brand" href="{{ auth()->check() ? route('home') : route('login') }}">
      <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <path d="M12 2.5c-.3 0-.6.2-.8.4C9 5.3 5 9.6 5 14a7 7 0 0 0 14 0c0-4.4-4-8.7-6.2-11.1-.2-.2-.5-.4-.8-.4z"/>
      </svg>
      AquaPoint
    </a>

    @auth
    <nav class="main" id="mainnav" aria-label="Main">

      @if($role === 'owner')
        <a href="{{ route('dashboard') }}" {!! $on('dashboard') !!}>Dashboard</a>
      @endif

      @if(in_array($role, ['owner', 'counter']))
        <a href="{{ route('sales.create') }}" {!! $on('sales.create') !!}>New sale</a>
        <a href="{{ route('sales.index') }}" {!! $on('sales.index', 'sales.show') !!}>Sales</a>
      @endif

      @if($role === 'customer')
        <a href="{{ route('customer.order') }}" {!! $on('customer.*') !!}>My orders</a>
      @endif

      @if(in_array($role, ['owner', 'counter', 'delivery']))
        <a href="{{ route('deliveries.index') }}" {!! $on('deliveries.*') !!}>
          Deliveries
          @if($pendingCount)
            <span class="badge warn">{{ $pendingCount }}</span>
          @endif
        </a>
      @endif

      @if($role === 'owner')
        <a href="{{ route('products.index') }}" {!! $on('products.*') !!}>Products</a>
        <a href="{{ route('reports.index') }}" {!! $on('reports.*') !!}>Reports</a>
        <a href="{{ route('users.index') }}" {!! $on('users.*') !!}>Users</a>
      @endif

    </nav>

    <div class="userbox">
      @if(in_array($role, ['owner', 'counter']))
        @include('partials.store-toggle')
      @endif

      <span class="who">
        <b>{{ auth()->user()->full_name }}</b>
        <small>{{ $roleLabel }}</small>
      </span>

      <form method="post" action="{{ route('logout') }}">
        @csrf
        <button class="alt">Log out</button>
      </form>
    </div>

    <button type="button" class="alt menu-btn sm" id="menuBtn" aria-expanded="false" aria-controls="mainnav">
      Menu
    </button>
    @endauth

  </div>
</header>

<main id="main">
  @if(session('ok'))
    <div class="flash ok" role="status">{{ session('ok') }}</div>
  @endif

  @if($errors->any())
    <div class="flash err" role="alert">
      @foreach($errors->all() as $e)
        <div>{{ $e }}</div>
      @endforeach
    </div>
  @endif

  @yield('content')
</main>

<script>
// Phone menu: the navigation opens and closes from the Menu button.
(function () {
  const b = document.getElementById('menuBtn');
  const n = document.getElementById('mainnav');

  if (b && n) {
    b.addEventListener('click', () => {
      b.setAttribute('aria-expanded', n.classList.toggle('open'));
    });
  }
})();

// Loading state: prevent accidental double form submissions.
document.addEventListener('submit', e => {
  if (e.defaultPrevented) return;

  const b = e.target.querySelector('button:not([type=button])');

  if (b) {
    setTimeout(() => {
      b.dataset.label = b.textContent;
      b.textContent = 'Please wait…';
      b.disabled = true;
    }, 0);
  }
});

// Restore buttons when returning with the browser's Back button.
window.addEventListener('pageshow', () => {
  document.querySelectorAll('button[data-label]').forEach(b => {
    b.textContent = b.dataset.label;
    b.disabled = false;
  });
});
</script>
@stack('scripts')
</body>
</html>