@extends('layouts.app')
@section('title', 'Staff preview')
@section('content')
{{-- Local-only: lets a frontend dev see the staff panel without login/database. --}}
<div class="flash warn">Preview mode (local only, no login). The Open/Closed button is below.</div>
<div class="card"><div class="toolbar"><h3>Store status</h3>@include('partials.store-toggle')</div></div>
@include('partials.live-requests')
@endsection
