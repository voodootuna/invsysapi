<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentStatus extends Model
{
    use HasFactory;

    protected $table = 'equipment_status';

    protected $fillable = [
        'equipment_item_id',
        'status',
        'condition_notes',
        'reported_by_user_id',
    ];

    /**
     * Get the equipment item
     */
    public function equipmentItem(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class);
    }

    /**
     * Get the user who reported the status
     */
    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_user_id');
    }

    /**
     * Check if equipment is available
     */
    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }

    /**
     * Check if equipment needs maintenance
     */
    public function needsMaintenance(): bool
    {
        return in_array($this->status, ['maintenance', 'broken']);
    }
}
