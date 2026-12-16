@extends('layouts.app')

@section('content')
<div class="container">
    <h3 class="mb-4">Admin Dashboard</h3>
    <div class="alert alert-primary">
        Welcome, {{ auth()->user()->name }}. You can manage users, branches, tickets and reports.
    </div>
    <p class="text-muted">Statistics will appear here in Phase 8.</p>
</div>
@endsection