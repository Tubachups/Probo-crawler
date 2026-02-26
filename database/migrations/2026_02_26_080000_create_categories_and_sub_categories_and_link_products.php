<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('url', 512)->unique();
            $table->timestamps();
        });

        Schema::create('sub_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('url', 512)->unique();
            $table->timestamps();

            $table->unique(['category_id', 'slug']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('sub_category_id')
                ->nullable()
                ->after('id')
                ->constrained('sub_categories')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sub_category_id');
        });

        Schema::dropIfExists('sub_categories');
        Schema::dropIfExists('categories');
    }
};

