<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product certifications (halal MUI, PIRT, BPOM).
 * Sellers submit a number and an optional document; an admin verifies it.
 * Only verified certifications are shown to buyers or used by the chatbot.
 * Documents are stored on the private disk, never under public/.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['halal_mui', 'pirt', 'bpom']);
            $table->string('number', 60);
            $table->string('document_path')->nullable();
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->string('rejection_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'type']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_certifications');
    }
};
