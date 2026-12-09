<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Smart Commerce core schema (revised ERD).
 *
 * Key decisions:
 * - A user opens at most one store; sellers are verified by an admin (stores.status).
 * - Products carry their ORIGIN (province/city), which is what the chatbot searches on.
 * - Products are never hard-deleted; status keeps order history intact.
 * - One checkout creates one order per store, so each seller owns its own order status.
 * - Order items snapshot name and price at purchase time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('province');
            $table->string('city');
            $table->text('bio')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'suspended'])->default('pending');
            $table->string('status_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            // Extra words the chatbot should map to this category, comma separated.
            $table->string('keywords')->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            $table->text('local_story')->nullable();
            $table->string('origin_province');
            $table->string('origin_city');
            $table->unsignedInteger('price');           // Rupiah, no decimals
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('weight_grams')->default(250);
            $table->string('image_path')->nullable();
            $table->enum('status', ['active', 'hidden', 'archived', 'removed'])->default('active');
            $table->string('removal_reason')->nullable();
            $table->unsignedInteger('sold_count')->default(0);
            $table->timestamps();

            $table->index(['status', 'origin_province']);
        });

        Schema::create('product_faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('question');
            $table->text('answer');
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');
            $table->string('keywords');
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            // Price when added; lets the cart warn the buyer if the seller changed it.
            $table->unsignedInteger('price_when_added');
            $table->timestamps();
            $table->unique(['cart_id', 'product_id']);
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label')->default('Home');
            $table->string('recipient_name');
            $table->string('phone', 30);
            $table->string('street');
            $table->string('city');
            $table->string('province');
            $table->string('postal_code', 10);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('checkouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('code')->unique();
            $table->text('shipping_address');           // Snapshot, not a foreign key
            $table->string('shipping_province');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('shipping_total');
            $table->unsignedInteger('grand_total');
            $table->enum('payment_status', ['unpaid', 'paid', 'failed', 'cancelled'])->default('unpaid');
            $table->string('payment_method')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkout_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained();
            $table->foreignId('buyer_id')->constrained('users');
            $table->string('code')->unique();
            $table->enum('status', ['unpaid', 'paid', 'processing', 'shipped', 'completed', 'cancelled'])->default('unpaid');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('shipping_fee');
            $table->unsignedInteger('total');
            $table->string('tracking_number')->nullable();
            $table->enum('cancelled_by', ['buyer', 'seller', 'system'])->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('processing_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['store_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');             // Snapshot
            $table->unsignedInteger('price_at_purchase'); // Snapshot
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('line_total');
            $table->timestamps();
        });

        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('body');
            $table->string('url')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('token', 64)->unique();      // Guests chat too
            $table->json('context')->nullable();        // Last filters, for follow-ups like "cheaper ones?"
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_session_id')->constrained()->cascadeOnDelete();
            $table->enum('sender', ['buyer', 'bot']);
            $table->text('message');
            $table->string('intent')->nullable();
            $table->json('filters')->nullable();
            $table->json('product_ids')->nullable();
            $table->unsignedInteger('result_count')->nullable();
            $table->boolean('relaxed')->default(false);  // True when filters were loosened to avoid zero results
            $table->tinyInteger('rating')->nullable();   // 1 helpful, -1 not helpful
            $table->string('parser')->nullable();        // Which NLP driver handled it
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'chat_messages', 'chat_sessions', 'user_notifications', 'order_items', 'orders',
            'checkouts', 'addresses', 'cart_items', 'carts', 'faqs', 'product_faqs',
            'products', 'categories', 'stores',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
