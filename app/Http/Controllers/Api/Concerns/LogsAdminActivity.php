<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\AdminActivityLog;
use App\Models\AdminUser;
use Illuminate\Http\Request;

trait LogsAdminActivity
{
    protected function currentAdmin(Request $request): ?AdminUser
    {
        /** @var AdminUser|null $admin */
        $admin = $request->attributes->get('admin_user');

        return $admin;
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    protected function recordActivity(
        Request $request,
        string $action,
        string $description,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $meta = null,
        ?AdminUser $explicitAdmin = null,
    ): void {
        $admin = $explicitAdmin ?? $this->currentAdmin($request);

        AdminActivityLog::query()->create([
            'admin_user_id' => $admin?->id,
            'admin_name' => $admin?->name ?? 'System',
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'meta' => $meta,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
