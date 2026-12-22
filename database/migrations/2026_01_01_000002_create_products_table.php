<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wp_id')->nullable()->unique();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('brand')->nullable()->index();
            $table->decimal('regular_price', 10, 2);
            $table->decimal('sale_price', 10, 2)->nullable();
            $table->decimal('price', 10, 2)->index();
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->string('primary_image')->nullable();
            $table->json('gallery')->nullable();
            $table->json('highlights')->nullable();
            $table->string('servings')->nullable();
            $table->string('weight')->nullable();
            $table->string('goal_tag')->nullable()->index();
            $table->unsignedInteger('stock')->default(25);
            $table->decimal('rating', 3, 2)->default(4.85);
            $table->unsignedInteger('reviews_count')->default(18);
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_bestseller')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
