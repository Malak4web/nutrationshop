<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_attributes')) {
            Schema::create('product_attributes', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('name_ar', 100)->nullable();
                $table->string('slug', 100)->unique();
                $table->string('type', 20)->default('pills'); // pills | swatch | select
                $table->json('preset_values')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'options')) {
                $table->json('options')->nullable()->after('highlights');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'selected_options')) {
                $table->json('selected_options')->nullable()->after('product_image');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'payment_proof_image')) {
                $table->string('payment_proof_image', 500)->nullable()->after('payment_method');
            }
            if (! Schema::hasColumn('orders', 'payment_reference')) {
                $table->string('payment_reference', 120)->nullable()->after('payment_proof_image');
            }
            if (! Schema::hasColumn('orders', 'payment_status')) {
                $table->string('payment_status', 30)->default('pending')->after('payment_reference');
            }
            if (! Schema::hasColumn('orders', 'whatsapp_notified')) {
                $table->boolean('whatsapp_notified')->default(false)->after('free_shaker_included');
            }
            if (! Schema::hasColumn('orders', 'whatsapp_notify_log')) {
                $table->string('whatsapp_notify_log', 300)->nullable()->after('whatsapp_notified');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_attributes');

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'options')) {
                $table->dropColumn('options');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'selected_options')) {
                $table->dropColumn('selected_options');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            $cols = array_filter(
                ['payment_proof_image', 'payment_reference', 'payment_status', 'whatsapp_notified', 'whatsapp_notify_log'],
                fn ($c) => Schema::hasColumn('orders', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
