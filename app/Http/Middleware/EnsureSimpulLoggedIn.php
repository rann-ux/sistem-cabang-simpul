<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSimpulLoggedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->has('role_key')) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}