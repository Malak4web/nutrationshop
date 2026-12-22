<?php

namespace App\Http\Middleware;

use App\Models\AdminSession;
use App\Support\AdminBootstrapper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        AdminBootstrapper::ensureInitialized();

        $token = $request->bearerToken() ?: (string) $request->header('X-Admin-Token', '');

        if ($token === '') {
            return response()->json([
                'message' => 'Authentication required. Please sign in to the Admin Portal.',
            ], 401);
        }

        $tokenHash = hash('sha256', $token);

        $session = AdminSession::query()
            ->with(['adminUser.role'])
            ->where('token_hash', $tokenHash)
            ->first();

        if (! $session || ! $session->adminUser || ! $session->adminUser->is_active) {
            return response()->json([
                'message' => 'Your admin session is invalid or your account has been disabled.',
            ], 401);
        }

        if ($session->expires_at && $session->expires_at->isPast()) {
            $session->delete();

            return response()->json([
                'message' => 'Your admin session has expired. Please sign in again.',
            ], 401);
        }

        if (! $session->last_used_at || $session->last_used_at->lt(now()->subMinutes(5))) {
            $session->forceFill(['last_used_at' => now()])->save();
        }

        $request->attributes->set('admin_user', $session->adminUser);
        $request->attributes->set('admin_session', $session);

        return $next($request);
    }
}
