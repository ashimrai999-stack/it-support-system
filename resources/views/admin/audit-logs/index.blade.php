@extends('layouts.app')

@section('content')
<div class="container">
    <h3 class="mb-3">Audit Log</h3>

    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="card card-body mb-3">
        <div class="row g-2">
            <div class="col-md-3">
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control" placeholder="Search description">
            </div>
            <div class="col-md-2">
                <select name="action" class="form-select">
                    <option value="">All actions</option>
                    @foreach ($actions as $a)
                        <option value="{{ $a }}" @selected(request('action') === $a)>{{ ucwords(str_replace('_', ' ', $a)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="model" class="form-select">
                    <option value="">All records</option>
                    @foreach ($models as $m)
                        <option value="{{ $m }}" @selected(request('model') === $m)>{{ $m }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="user_id" class="form-select">
                    <option value="">All users</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-outline-primary">Filter</button>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">From</label>
                <input type="date" name="from" value="{{ request('from') }}" class="form-control @error('from') is-invalid @enderror">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">To</label>
                <input type="date" name="to" value="{{ request('to') }}" class="form-control @error('to') is-invalid @enderror">
            </div>
        </div>
        @if (request()->hasAny(['search', 'action', 'model', 'user_id', 'from', 'to']))
            <div class="mt-2"><a href="{{ route('admin.audit-logs.index') }}">Clear filters</a></div>
        @endif
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        @php
                            $color = match ($log->action) {
                                'created' => 'success',
                                'updated' => 'info',
                                'deleted' => 'danger',
                                'login' => 'primary',
                                'login_failed' => 'warning',
                                default => 'secondary',
                            };
                            $keys = array_unique(array_merge(
                                array_keys($log->old_values ?? []),
                                array_keys($log->new_values ?? [])
                            ));
                        @endphp
                        <tr>
                            <td class="text-nowrap">{{ $log->created_at?->format('d M Y, h:i A') }}</td>
                            <td>{{ $log->user->name ?? 'System' }}</td>
                            <td><span class="badge bg-{{ $color }}">{{ ucwords(str_replace('_', ' ', $log->action)) }}</span></td>
                            <td>
                                {{ $log->description }}
                                @if (count($keys))
                                    <details class="mt-1">
                                        <summary class="small text-primary">Details</summary>
                                        <table class="table table-sm table-bordered mt-1 mb-0">
                                            <thead>
                                                <tr><th>Field</th><th>Before</th><th>After</th></tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($keys as $k)
                                                    <tr>
                                                        <td>{{ $k }}</td>
                                                        <td>{{ $log->old_values[$k] ?? '-' }}</td>
                                                        <td>{{ $log->new_values[$k] ?? '-' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </details>
                                @endif
                            </td>
                            <td class="text-muted">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No log entries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $logs->links() }}</div>
</div>
@endsection