<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if (!$user || !($user instanceof \App\Models\Admin)) {
            return response()->json([
                'success' => false,
                'message' => 'Admin access required',
                'errors' => [],
            ], 403);
        }

        return $next($request);
    }
}
