<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'serial_number',
        'purchase_date',
        'photo_path',
        'notes',
        'is_active'
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Get the photo URL accessor
     */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset('storage/' . $this->photo_path) : null;
    }

    /**
     * Get the current assignment for the equipment
     */
    public function assignment(): HasOne
    {
        return $this->hasOne(EquipmentAssignment::class);
    }

    /**
     * Get the current status for the equipment
     */
    public function status(): HasOne
    {
        return $this->hasOne(EquipmentStatus::class);
    }

    /**
     * Get all movements for the equipment
     */
    public function movements(): HasMany
    {
        return $this->hasMany(EquipmentMovement::class);
    }

    /**
     * Get all requests for the equipment
     */
    public function requests(): HasMany
    {
        return $this->hasMany(EquipmentRequest::class);
    }
}
