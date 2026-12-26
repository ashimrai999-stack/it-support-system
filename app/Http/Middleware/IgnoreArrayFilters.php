<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// A web address like /tickets?search[]=x sends a list where a single word is expected.
// Such filters are simply ignored instead of causing a 500 error.
class IgnoreArrayFilters
{
    private const KEYS = [
        'search', 'status', 'priority', 'category_id', 'branch_id', 'role', 'visibility',
        'category', 'user_id', 'action', 'model', 'from', 'to', 'mine', 'group',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            foreach (self::KEYS as $key) {
                if (is_array($request->query($key))) {
                    $request->query->remove($key);
                }
            }
        }

        return $next($request);
    }
}
