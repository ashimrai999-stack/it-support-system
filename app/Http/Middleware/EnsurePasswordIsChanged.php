<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // A user with a temporary password may only change it, or log out.
        if ($user
            && $user->must_change_password
            && ! $request->routeIs('account.password.*', 'logout')) {
            return redirect()->route('account.password.edit')
                ->with('error', 'Please choose your own password before you continue.');
        }

        return $next($request);
    }
}
