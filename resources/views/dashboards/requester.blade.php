@extends('layouts.app')

@section('content')
<div class="container">
    <h3 class="mb-4">My Support Requests</h3>

    <div class="alert alert-info">
        Welcome, {{ auth()->user()->name }}. Submit a new request or track the ones you already sent.
    </div>

    <div class="mb-4">
        <a href="{{ route('tickets.create') }}" class="btn btn-primary">+ New Ticket</a>
        <a href="{{ route('tickets.index') }}" class="btn btn-outline-primary">View My Tickets</a>
    </div>

    <div class="row g-3">
        <div class="col-6 col-md-3">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold">{{ $stats['total'] }}</div>
                <div class="text-muted">My tickets</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold text-warning">{{ $stats['active'] }}</div>
                <div class="text-muted">Being handled</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold text-success">{{ $stats['resolved'] }}</div>
                <div class="text-muted">Resolved</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center h-100"><div class="card-body">
                <div class="fs-2 fw-semibold text-secondary">{{ $stats['closed'] }}</div>
                <div class="text-muted">Closed</div>
            </div></div>
        </div>
    </div>
</div>
@endsection