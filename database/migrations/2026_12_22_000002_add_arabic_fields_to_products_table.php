<?php

use App\Support\ArabicProductCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'short_description_ar')) {
                $table->text('short_description_ar')->nullable()->after('short_description');
            }
            if (! Schema::hasColumn('products', 'description_ar')) {
                $table->longText('description_ar')->nullable()->after('description');
            }
            if (! Schema::hasColumn('products', 'highlights_ar')) {
                $table->json('highlights_ar')->nullable()->after('highlights');
            }
        });

        ArabicProductCatalog::syncDatabase();
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('products', 'short_description_ar') ? 'short_description_ar' : null,
                Schema::hasColumn('products', 'description_ar') ? 'description_ar' : null,
                Schema::hasColumn('products', 'highlights_ar') ? 'highlights_ar' : null,
            ]);
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
