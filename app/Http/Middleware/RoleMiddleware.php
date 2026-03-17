<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        if (empty($roles)) {
            return $next($request);
        }

        $user = auth()->user();
        $roleName = $user->role?->name;

        // Permite passar uma ou varias roles no middleware, ex: role:admin,gestor
        if ($roleName === null || !in_array($roleName, $roles, true)) {
            abort(403, 'Acesso negado. Permissao insuficiente.');
        }

        return $next($request);
    }
}