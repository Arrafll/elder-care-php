<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CaregiverOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->isCaregiver()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Caregiver access required.',
                'data' => null,
            ], 403);
        }

        if (!$request->user()->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your account has been deactivated.',
                'data' => null,
            ], 403);
        }

        return $next($request);
    }
}
