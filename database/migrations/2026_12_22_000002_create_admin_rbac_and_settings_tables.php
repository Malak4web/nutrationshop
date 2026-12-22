<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_roles')) {
            Schema::create('admin_roles', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('slug', 100)->unique();
                $table->string('description', 255)->nullable();
                $table->json('permissions');
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('admin_users')) {
            Schema::create('admin_users', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_role_id')->constrained('admin_roles');
                $table->string('name', 120);
                $table->string('email', 150)->unique();
                $table->string('phone', 40)->nullable();
                $table->string('password');
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip', 64)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('admin_sessions')) {
            Schema::create('admin_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_user_id')->constrained('admin_users')->cascadeOnDelete();
                $table->string('token_hash', 64)->unique();
                $table->string('device_name', 160)->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('admin_activity_logs')) {
            Schema::create('admin_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_user_id')->nullable()->constrained('admin_users')->nullOnDelete();
                $table->string('admin_name', 120);
                $table->string('action', 100)->index();
                $table->string('entity_type', 60)->nullable();
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->string('description', 400);
                $table->json('meta')->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (! Schema::hasTable('store_settings')) {
            Schema::create('store_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->string('group', 50)->default('general');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
        Schema::dropIfExists('admin_activity_logs');
        Schema::dropIfExists('admin_sessions');
        Schema::dropIfExists('admin_users');
        Schema::dropIfExists('admin_roles');
    }
};
