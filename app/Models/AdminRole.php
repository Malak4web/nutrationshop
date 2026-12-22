<?php

namespace App\Models;

use App\Support\AdminPermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdminRole extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'permissions',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_system' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(AdminUser::class, 'admin_role_id');
    }

    public function hasPermission(string $permission): bool
    {
        $perms = $this->permissions ?? [];

        if (in_array('*', $perms, true)) {
            return true;
        }

        return in_array($permission, $perms, true);
    }

    /**
     * Return expanded permission keys for the frontend UI.
     *
     * @return list<string>
     */
    public function resolvedPermissions(): array
    {
        $perms = $this->permissions ?? [];
        if (in_array('*', $perms, true)) {
            return array_values(array_unique(['*', ...AdminPermissions::allKeys()]));
        }

        return array_values(array_unique($perms));
    }
}
