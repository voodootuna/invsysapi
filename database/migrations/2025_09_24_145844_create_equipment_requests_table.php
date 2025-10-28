<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_item_id')->constrained()->onDelete('cascade');
            $table->foreignId('from_user_id')->nullable()->constrained('users')->onDelete('cascade'); // Current user (null = warehouse)
            $table->foreignId('to_user_id')->constrained('users')->onDelete('cascade'); // Requesting user
            $table->foreignId('from_location_id')->constrained('locations')->onDelete('cascade');
            $table->foreignId('to_location_id')->constrained('locations')->onDelete('cascade');
            $table->enum('status', ['pending', 'approved', 'denied', 'cancelled'])->default('pending');
            $table->text('reason')->nullable(); // Reason for request
            $table->text('admin_notes')->nullable(); // Admin decision notes
            $table->foreignId('processed_by_user_id')->nullable()->constrained('users')->onDelete('set null'); // Admin who processed
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index(['status', 'requested_at']);
            $table->index(['to_user_id', 'status']);
            $table->index(['equipment_item_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_requests');
    }
};