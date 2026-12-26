<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    private const MODELS = ['Ticket', 'User', 'Branch', 'Category', 'Comment', 'WorkLog', 'Attachment', 'Article', 'Setting'];

    private const ACTIONS = ['created', 'updated', 'deleted', 'login', 'logout', 'login_failed'];

    public function index(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $logs = AuditLog::with('user')
            ->when($request->input('action'), fn ($q, $v) => $q->where('action', $v))
            ->when($request->input('user_id'), fn ($q, $v) => $q->where('user_id', $v))
            ->when(
                in_array($request->input('model'), self::MODELS, true),
                fn ($q) => $q->where('auditable_type', 'App\\Models\\'.$request->input('model'))
            )
            ->when($request->input('from'), fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->input('to'), fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($request->input('search'), fn ($q, $v) => $q->where('description', 'like', "%{$v}%"))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'models' => self::MODELS,
            'actions' => self::ACTIONS,
        ]);
    }
}
