<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Semantic search: one embedding per product, built from name + description + local_story.
 * Stored as JSON {"model": "...", "vector": [...]} so vectors from a different provider
 * are recognised as stale and rebuilt by `php artisan products:embed`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('embedding')->nullable()->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('embedding'));
    }
};
