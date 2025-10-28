<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipment_item_id',
        'equipment_request_id',
        'from_user_id',
        'from_location_id',
        'to_user_id',
        'to_location_id',
        'movement_type',
        'notes',
        'moved_by_user_id',
        'moved_at',
    ];

    protected $casts = [
        'moved_at' => 'datetime',
    ];

    /**
     * Get the equipment item that was moved
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class, 'equipment_item_id');
    }

    /**
     * Get the request that triggered this movement (if applicable)
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(EquipmentRequest::class, 'equipment_request_id');
    }

    /**
     * Get the user who had the equipment before (null = warehouse)
     */
    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /**
     * Get the location where equipment was before
     */
    public function fromLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    /**
     * Get the user who has the equipment now (null = warehouse)
     */
    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    /**
     * Get the location where equipment is now
     */
    public function toLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    /**
     * Get the user who executed the movement
     */
    public function movedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moved_by_user_id');
    }

    /**
     * Check if movement was from warehouse
     */
    public function isFromWarehouse(): bool
    {
        return $this->from_user_id === null;
    }

    /**
     * Check if movement was to warehouse
     */
    public function isToWarehouse(): bool
    {
        return $this->to_user_id === null;
    }

    /**
     * Check if movement was triggered by a request
     */
    public function isFromRequest(): bool
    {
        return $this->equipment_request_id !== null;
    }

    /**
     * Check if movement was a direct assignment
     */
    public function isDirectAssignment(): bool
    {
        return $this->movement_type === 'direct_assignment';
    }

    /**
     * Get movement summary for display
     */
    public function getSummary(): string
    {
        $from = $this->isFromWarehouse() ? 'Warehouse' : $this->fromUser->name;
        $to = $this->isToWarehouse() ? 'Warehouse' : $this->toUser->name;

        return "{$this->equipment->name}: {$from} → {$to}";
    }
}