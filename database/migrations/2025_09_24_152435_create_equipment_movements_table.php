<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_item_id')->constrained()->onDelete('cascade');
            $table->foreignId('equipment_request_id')->nullable()->constrained()->onDelete('set null'); // Optional - if from request

            // From (previous state)
            $table->foreignId('from_user_id')->nullable()->constrained('users')->onDelete('set null'); // null = warehouse
            $table->foreignId('from_location_id')->constrained('locations')->onDelete('cascade');

            // To (new state)
            $table->foreignId('to_user_id')->nullable()->constrained('users')->onDelete('set null'); // null = warehouse
            $table->foreignId('to_location_id')->constrained('locations')->onDelete('cascade');

            $table->enum('movement_type', ['request_approval', 'direct_assignment', 'return_to_warehouse', 'maintenance', 'repair']);
            $table->text('notes')->nullable(); // Movement notes/reason
            $table->foreignId('moved_by_user_id')->constrained('users')->onDelete('cascade'); // Who executed the move
            $table->timestamp('moved_at')->useCurrent();
            $table->timestamps();

            // Indexes for performance - history queries are frequent
            $table->index(['equipment_item_id', 'moved_at']);
            $table->index(['to_user_id', 'moved_at']);
            $table->index(['from_user_id', 'moved_at']);
            $table->index(['movement_type', 'moved_at']);
            $table->index(['moved_at']); // General chronological queries
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_movements');
    }
};