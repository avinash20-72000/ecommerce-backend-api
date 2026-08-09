<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerMiddleware
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if (!$user || !($user instanceof User)) {
            return response()->json([
                'success' => false,
                'message' => 'Customer access required',
                'errors' => [],
            ], 403);
        }

        return $next($request);
    }
}
