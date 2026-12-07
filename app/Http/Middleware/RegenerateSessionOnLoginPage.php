<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RegenerateSessionOnLoginPage
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->isMethod('GET')
            && $request->hasSession()
            && $this->isStaffLoginPath($request)
        ) {
            $request->session()->regenerate(true);
        }

        return $next($request);
    }

    private function isStaffLoginPath(Request $request): bool
    {
        return $request->is('admin/login', 'staff/login')
            || str_ends_with($request->path(), '/login');
    }
}
