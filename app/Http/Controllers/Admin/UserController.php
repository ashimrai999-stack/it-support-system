<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Services\EmailService;
use App\Services\TicketWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('branch')
            ->when($request->search, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->role, fn ($q, $v) => $q->where('role', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', [
            'user' => new User,
            'branches' => $this->branches(),
        ]);
    }

    public function store(Request $request, EmailService $email)
    {
        $data = $this->validated($request);

        $user = new User($data);

        // The password the admin types is temporary: the user must replace it at first login.
        $user->must_change_password = true;
        $user->save();

        // The email contains the login and the temporary password.
        $email->accountCreated($user, $data['password']);

        return redirect()->route('admin.users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', [
            'user' => $user,
            'branches' => $this->branches(),
        ]);
    }

    public function update(Request $request, User $user, EmailService $email, TicketWorkflowService $workflow)
    {
        $data = $this->validated($request, $user);
        $isSelf = $user->is($request->user());

        // An admin cannot demote or deactivate their own account (avoids locking everyone out).
        if ($isSelf) {
            $data['role'] = Role::Admin->value;
            $data['status'] = 'active';
        }

        $newPassword = $data['password'] ?? null;

        // Remember this BEFORE the user is changed.
        $wasActiveTechnician = $user->isTechnician() && $user->isActive();

        $user->fill($data);

        // A password set by the admin for someone else is temporary.
        if ($newPassword && ! $isSelf) {
            $user->must_change_password = true;
        }

        $user->save();

        // A technician who was deactivated or given another role must not keep their tickets.
        $released = ($wasActiveTechnician && ! ($user->isTechnician() && $user->isActive()))
            ? $workflow->releaseFrom($user, $request->user())
            : 0;

        if ($newPassword) {
            // Someone else's password: email it as a temporary password.
            // The admin's own password: alert only, never the password.
            $email->passwordChanged($user, byAdmin: ! $isSelf, temporaryPassword: $isSelf ? null : $newPassword);
        }

        return redirect()->route('admin.users.index')->with(
            'success',
            'User updated.' . ($released ? " {$released} ticket(s) went back to the queue." : '')
        );
    }

    public function toggleStatus(Request $request, User $user, TicketWorkflowService $workflow)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $wasActive = $user->isActive();

        $user->update(['status' => $user->isActive() ? 'inactive' : 'active']);

        // A technician who is switched off must not keep tickets that nobody can work on.
        $released = ($wasActive && ! $user->isActive() && $user->isTechnician())
            ? $workflow->releaseFrom($user, $request->user())
            : 0;

        return back()->with('success', 'User is now ' . $user->status . '.'
            . ($released ? " {$released} ticket(s) went back to the queue." : ''));
    }

    private function branches()
    {
        return Branch::where('status', 'active')->orderBy('name')->get();
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::enum(Role::class)],
            'branch_id' => ['required', Rule::exists('branches', 'id')],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ]);

        // On edit, an empty password means "keep the old one".
        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }
}