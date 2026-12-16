@extends('layouts.app')

@section('content')
<div class="container">
    <h3 class="mb-4">My Support Requests</h3>
    <div class="alert alert-info">
        Welcome, {{ auth()->user()->name }}. You will be able to submit and track IT requests here.
    </div>
</div>
@endsection