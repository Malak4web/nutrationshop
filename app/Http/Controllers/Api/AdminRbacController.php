<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\LogsAdminActivity;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Support\AdminPermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminRbacController extends Controller
{
    use LogsAdminActivity;

    public function roles(): JsonResponse
    {
        $roles = AdminRole::query()
            ->withCount('users')
            ->orderByDesc('is_system')
            ->orderBy('id')
            ->get();

        return response()->json([
            'roles' => $roles,
            'permission_catalog' => AdminPermissions::catalog(),
            'all_permission_keys' => AdminPermissions::allKeys(),
        ]);
    }

    public function storeRole(Request $request): JsonResponse
    {
        $validKeys = array_merge(['*'], AdminPermissions::allKeys());

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:admin_roles,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in($validKeys)],
        ]);

        $baseSlug = Str::slug($data['name']) ?: 'role';
        $slug = $baseSlug;
        $i = 1;
        while (AdminRole::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$i}";
            $i++;
        }

        $permissions = in_array('*', $data['permissions'], true)
            ? ['*']
            : array_values(array_unique($data['permissions']));

        $role = AdminRole::query()->create([
            'name' => trim($data['name']),
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'permissions' => $permissions,
            'is_system' => false,
        ]);

        $this->recordActivity(
            $request,
            'role.created',
            "Created role \"{$role->name}\" with ".count($permissions).' permissions',
            'role',
            $role->id,
            ['permissions' => $permissions],
        );

        return response()->json(['role' => $role->loadCount('users')], 201);
    }

    public function updateRole(Request $request, AdminRole $role): JsonResponse
    {
        $validKeys = array_merge(['*'], AdminPermissions::allKeys());

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100', Rule::unique('admin_roles', 'name')->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['sometimes', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in($validKeys)],
        ]);

        if ($role->is_system && isset($data['permissions']) && ! in_array('*', $data['permissions'], true)) {
            return response()->json([
                'message' => 'Super Admin system role must retain full wildcard (*) permissions.',
            ], 422);
        }

        if (isset($data['permissions'])) {
            $data['permissions'] = in_array('*', $data['permissions'], true)
                ? ['*']
                : array_values(array_unique($data['permissions']));
        }

        $role->update($data);

        $this->recordActivity(
            $request,
            'role.updated',
            "Updated role \"{$role->name}\"",
            'role',
            $role->id,
            ['permissions_count' => count($role->permissions ?? [])],
        );

        return response()->json(['role' => $role->fresh()->loadCount('users')]);
    }

    public function destroyRole(Request $request, AdminRole $role): JsonResponse
    {
        if ($role->is_system) {
            return response()->json([
                'message' => 'System roles cannot be deleted.',
            ], 422);
        }

        if ($role->users()->exists()) {
            return response()->json([
                'message' => 'Reassign team members from this role before deleting it.',
            ], 422);
        }

        $name = $role->name;
        $roleId = $role->id;
        $role->delete();

        $this->recordActivity($request, 'role.deleted', "Deleted role \"{$name}\"", 'role', $roleId);

        return response()->json(['deleted' => true]);
    }

    public function team(): JsonResponse
    {
        $members = AdminUser::query()
            ->with('role:id,name,slug,is_system,permissions')
            ->orderBy('id')
            ->get();

        return response()->json([
            'team' => $members,
        ]);
    }

    public function storeTeamMember(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:admin_users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'admin_role_id' => ['required', 'exists:admin_roles,id'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $member = AdminUser::query()->create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => ! empty($data['phone']) ? trim($data['phone']) : null,
            'admin_role_id' => $data['admin_role_id'],
            'password' => Hash::make($data['password']),
            'is_active' => $data['is_active'] ?? true,
        ]);

        $member->load('role:id,name,slug,is_system,permissions');

        $this->recordActivity(
            $request,
            'admin.created',
            "Created staff account \"{$member->name}\" ({$member->email}) as {$member->role?->name}",
            'admin_user',
            $member->id,
        );

        return response()->json(['member' => $member], 201);
    }

    public function updateTeamMember(Request $request, AdminUser $adminUser): JsonResponse
    {
        $current = $this->currentAdmin($request);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'email', 'max:150', Rule::unique('admin_users', 'email')->ignore($adminUser->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'admin_role_id' => ['sometimes', 'exists:admin_roles,id'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($current && $current->id === $adminUser->id && array_key_exists('is_active', $data) && ! $data['is_active']) {
            return response()->json([
                'message' => 'You cannot deactivate your own active admin account.',
            ], 422);
        }

        if (isset($data['email'])) {
            $data['email'] = strtolower(trim($data['email']));
        }

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
            $adminUser->sessions()->delete();
        } else {
            unset($data['password']);
        }

        $adminUser->update($data);

        if (array_key_exists('is_active', $data) && ! $data['is_active']) {
            $adminUser->sessions()->delete();
        }

        $adminUser->load('role:id,name,slug,is_system,permissions');

        $this->recordActivity(
            $request,
            'admin.updated',
            "Updated staff account \"{$adminUser->name}\"",
            'admin_user',
            $adminUser->id,
        );

        return response()->json(['member' => $adminUser]);
    }

    public function destroyTeamMember(Request $request, AdminUser $adminUser): JsonResponse
    {
        $current = $this->currentAdmin($request);

        if ($current && $current->id === $adminUser->id) {
            return response()->json([
                'message' => 'You cannot delete your own account.',
            ], 422);
        }

        $superAdminsCount = AdminUser::query()
            ->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('slug', 'super-admin'))
            ->count();

        if ($adminUser->role?->slug === 'super-admin' && $superAdminsCount <= 1) {
            return response()->json([
                'message' => 'Cannot delete the last active Super Admin account.',
            ], 422);
        }

        $name = $adminUser->name;
        $email = $adminUser->email;
        $id = $adminUser->id;
        $adminUser->sessions()->delete();
        $adminUser->delete();

        $this->recordActivity(
            $request,
            'admin.deleted',
            "Deleted staff account \"{$name}\" ({$email})",
            'admin_user',
            $id,
        );

        return response()->json(['deleted' => true]);
    }

    public function activityLogs(Request $request): JsonResponse
    {
        $limit = min(200, max(20, (int) $request->integer('limit', 100)));
        $logs = AdminActivityLog::query()
            ->latest('created_at')
            ->limit($limit)
            ->get();

        return response()->json(['logs' => $logs]);
    }
}
