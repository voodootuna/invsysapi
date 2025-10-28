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
        Schema::create('equipment_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_item_id')->unique()->constrained('equipment_items');
            $table->foreignId('user_id')->nullable()->constrained('users'); // null = warehouse
            $table->foreignId('location_id')->constrained('locations');
            $table->timestamp('assigned_at');
            $table->foreignId('assigned_by_user_id')->constrained('users');
            $table->timestamps();

            // Indexes for performance
            $table->index('user_id');
            $table->index('location_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment_assignments');
    }
};
