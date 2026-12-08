<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEditorialStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isEditorialStaff()) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. Editorial or admin access required.',
            ], 403);
        }

        return $next($request);
    }
}
