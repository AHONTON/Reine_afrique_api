<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add 'en_attente', 'valide', 'refuse' to the enum
        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('en_discussion', 'confirmee', 'en_preparation', 'livree', 'annulee', 'en_attente', 'valide', 'refuse') DEFAULT 'en_attente'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original list (WARNING: this might fail if data exists with new statuses)
        // We will just keep it as is or revert carefully. For this context, standard revert logic is acceptable.
        // But preventing data loss is better, so maybe just leave it provided we know what we do.
        // For strictness:
        // DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('en_discussion', 'confirmee', 'en_preparation', 'livree', 'annulee') DEFAULT 'en_discussion'");
    }
};
