<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->status !== 'active') return response()->json(['message' => 'Tu cuenta está suspendida.'], 403);
        return $next($request);
    }
}
