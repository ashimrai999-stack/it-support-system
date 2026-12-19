@extends('layouts.app')

@section('content')
<div class="container text-center py-5" style="max-width: 600px;">
    <div class="display-1 text-primary"><i class="bi bi-shield-lock"></i></div>
    <h2 class="mt-3">403 &middot; Access denied</h2>
    <p class="text-muted">
        {{ $exception->getMessage() ?: 'You do not have permission to open this page.' }}
    </p>
    <a href="{{ url('/home') }}" class="btn btn-primary">Back to my dashboard</a>
</div>
@endsection