<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'serial_number' => $this->serial_number,
            'purchase_date' => $this->purchase_date?->format('Y-m-d'),
            'photo_url' => $this->photo_url,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'current_assignment' => $this->when($this->relationLoaded('assignment'), function () {
                $assignment = $this->assignment;
                if (!$assignment) return null;

                return [
                    'user' => $assignment->user ? [
                        'id' => $assignment->user->id,
                        'name' => $assignment->user->name,
                        'role' => $assignment->user->role,
                    ] : null,
                    'location' => [
                        'id' => $assignment->location->id,
                        'name' => $assignment->location->name,
                        'type' => $assignment->location->type,
                    ],
                    'assigned_at' => $assignment->assigned_at->toIso8601String(),
                    'assigned_by' => $assignment->assignedBy->name,
                    'is_in_warehouse' => $assignment->isInWarehouse(),
                ];
            }),
            'current_status' => $this->when($this->relationLoaded('status'), function () {
                $status = $this->status;
                if (!$status) return null;

                return [
                    'status' => $status->status,
                    'condition_notes' => $status->condition_notes,
                    'reported_by' => $status->reportedBy?->name,
                    'updated_at' => $status->updated_at->toIso8601String(),
                ];
            }),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
