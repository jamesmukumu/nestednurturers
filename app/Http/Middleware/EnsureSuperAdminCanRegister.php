<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdminCanRegister
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            $request->user('admin') instanceof Admin
                && $request->user('admin')->isAdmin,
            403,
        );

        return $next($request);
    }
}
