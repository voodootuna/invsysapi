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
        Schema::create('equipment_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_item_id')->unique()->constrained('equipment_items');
            $table->enum('status', ['available', 'assigned', 'maintenance', 'broken', 'retired'])
                  ->default('available');
            $table->text('condition_notes')->nullable();
            $table->foreignId('reported_by_user_id')->nullable()->constrained('users');
            $table->timestamps();

            // Index for performance
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment_status');
    }
};
