<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'notes')) {
                $table->text('notes')->nullable()->after('address');
            }
            if (! Schema::hasColumn('customers', 'tags')) {
                $table->json('tags')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('customers', 'source')) {
                $table->string('source', 40)->default('storefront')->after('is_registered');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'admin_notes')) {
                $table->text('admin_notes')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('orders', 'tracking_number')) {
                $table->string('tracking_number', 100)->nullable()->after('status');
            }
        });

        Schema::table('coupons', function (Blueprint $table) {
            if (! Schema::hasColumn('coupons', 'used_count')) {
                $table->unsignedInteger('used_count')->default(0)->after('min_order_amount');
            }
            if (! Schema::hasColumn('coupons', 'max_uses')) {
                $table->unsignedInteger('max_uses')->nullable()->after('used_count');
            }
            if (! Schema::hasColumn('coupons', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('is_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(array_filter(['notes', 'tags', 'source'], fn ($c) => Schema::hasColumn('customers', $c)));
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(array_filter(['admin_notes', 'tracking_number'], fn ($c) => Schema::hasColumn('orders', $c)));
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(array_filter(['used_count', 'max_uses', 'expires_at'], fn ($c) => Schema::hasColumn('coupons', $c)));
        });
    }
};
