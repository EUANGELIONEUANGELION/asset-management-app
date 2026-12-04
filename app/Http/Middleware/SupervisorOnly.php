<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupervisorOnly
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check() || !in_array(Auth::user()->role, ['admin', 'supervisor'])) {
            abort(403, 'Akses ditolak. Halaman ini hanya untuk Supervisor dan Admin.');
        }

        return $next($request);
    }
}