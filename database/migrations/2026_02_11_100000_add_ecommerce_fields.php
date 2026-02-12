<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('image')->nullable()->after('description');
            $table->boolean('is_available')->default(true)->after('stock');
            $table->boolean('is_promo')->default(false)->after('price_per_meter');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_status')->default('en_attente')->after('status');
            // Allow nullable client_id for guest checkout if not strictly enforced by foreign key constraint logic in code
            // But usually we might want to make it nullable using raw SQL if already exists, or just ensure we create a client record.
            // For this migration let's just add the delivery_status and maybe guest info columns if we store them directly on order json or columns
            $table->json('guest_info')->nullable()->after('client_id'); // Store guest name, phone, address here if no client_id
        });
        
        // Update client table for city
         Schema::table('clients', function (Blueprint $table) {
            $table->string('city')->nullable()->after('address');
            $table->string('first_name')->nullable()->after('name'); // splitting name if needed
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['image', 'is_available', 'is_promo']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_status', 'guest_info']);
        });

        Schema::table('clients', function (Blueprint $table) {
             $table->dropColumn(['city', 'first_name']);
        });
    }
};
