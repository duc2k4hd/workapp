<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdminMiddleware
{
    /**
     * Chỉ cho phép tài khoản Super Admin (admin@workapp.ap.vn) truy cập.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null || ! $user->isSuperAdmin()) {
            abort(403, 'Chỉ tài khoản quản trị cấp cao mới có quyền truy cập khu vực này.');
        }

        return $next($request);
    }
}
