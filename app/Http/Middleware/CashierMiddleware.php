<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CashierMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if (!Auth::check() || !$user || !$user->isCashier()) {
            return redirect('/')->with('error', 'Acceso denegado. Solo cajeros.');
        }

        return $next($request);
    }
}