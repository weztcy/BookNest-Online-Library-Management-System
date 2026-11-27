<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Permission
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        abort_unless($request->user()?->status === 'Active' && $request->user()?->isStaff() && $request->user()?->hasPermission($permission), 403, 'Anda tidak memiliki izin untuk tindakan ini.');

        return $next($request);
    }
}
