@extends('layouts.app')
@section('title', 'Create account')
@section('content')
<div class="card auth">
  <h2>Create account</h2>
  <p><small>Order water for delivery and track your requests.</small></p>
  <form method="post" action="{{ url('/register') }}">@csrf
    <label for="full_name">Full name</label><input id="full_name" name="full_name" value="{{ old('full_name') }}" maxlength="100" autocomplete="name" autofocus required>
    <label for="contact_number">Phone number</label><input id="contact_number" name="contact_number" value="{{ old('contact_number') }}" maxlength="15" inputmode="tel" autocomplete="tel" required>
    <label for="address">Delivery address</label><input id="address" name="address" value="{{ old('address') }}" maxlength="255" autocomplete="street-address" required>
    <label for="username">Username</label><input id="username" name="username" value="{{ old('username') }}" maxlength="50" autocomplete="username" autocapitalize="none" required>
    <label for="password">Password <small>(at least 8 characters)</small></label><input id="password" type="password" name="password" autocomplete="new-password" required>
    <label for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
    <button>Create account</button>
  </form>
  <p><small>Already have an account? <a href="{{ route('login') }}">Sign in</a></small></p>
</div>
@endsection