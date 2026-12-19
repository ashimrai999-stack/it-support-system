@extends('layouts.app')

@section('content')
<div class="container text-center py-5" style="max-width: 600px;">
    <div class="display-1 text-primary"><i class="bi bi-search"></i></div>
    <h2 class="mt-3">404 &middot; Page not found</h2>
    <p class="text-muted">The page you are looking for does not exist or was moved.</p>
    <a href="{{ url('/home') }}" class="btn btn-primary">Back to my dashboard</a>
</div>
@endsection