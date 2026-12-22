<?php

namespace App\Http\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminPermission
{
    /**
     * Require one or more permissions (pipe-separated OR list, e.g. "products.create|products.edit").
     */
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        /** @var AdminUser|null $admin */
        $admin = $request->attributes->get('admin_user');

        if (! $admin) {
            return response()->json([
                'message' => 'Unauthenticated admin request.',
            ], 401);
        }

        $required = array_values(array_filter(array_map('trim', explode('|', $permissions))));

        if (! empty($required) && ! $admin->hasAnyPermission($required)) {
            return response()->json([
                'message' => 'You do not have permission to perform this action.',
                'required_permissions' => $required,
            ], 403);
        }

        return $next($request);
    }
}
