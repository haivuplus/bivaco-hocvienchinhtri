<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     * Supports comma-separated permission names (OR logic).
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = Auth::user();

        if (! $user) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'error' => true,
                    'message' => __('Unauthenticated.'),
                ], 401);
            }

            return redirect()->guest(route('login'));
        }

        if (! $user->isActiveAccount()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'error' => true,
                    'message' => __('Your account is locked or expired.'),
                ], 403);
            }

            return redirect()->route('login')->with('error', __('Your account is locked or expired.'));
        }

        $requiredPermissions = [];
        foreach ($permissions as $group) {
            foreach (explode(',', $group) as $item) {
                $trimmed = trim($item);
                if ($trimmed !== '') {
                    $requiredPermissions[] = $trimmed;
                }
            }
        }

        if (! empty($requiredPermissions) && ! $user->hasPermission($requiredPermissions)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'error' => true,
                    'message' => __('You do not have permission to perform this action.'),
                ], 403);
            }

            abort(403, __('You do not have permission to access this resource.'));
        }

        return $next($request);
    }
}
