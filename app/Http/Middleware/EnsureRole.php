<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $userRole = strtolower($user->role ?? 'operator');

        // Super Admin (Owner / CEO) selalu memiliki akses penuh ke seluruh aplikasi
        if ($userRole === 'super_admin' || in_array($userRole, $roles, true)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax() || $request->header('X-SPA')) {
            return response()->json([
                'message' => 'Akses ditolak. Role Anda (' . strtoupper($userRole) . ') tidak memiliki izin untuk halaman ini.',
            ], 403);
        }

        return redirect()->route('dashboard')
            ->withErrors(['access' => 'Akses ditolak. Role Anda (' . strtoupper($userRole) . ') tidak memiliki izin untuk menu tersebut.']);
    }
}
