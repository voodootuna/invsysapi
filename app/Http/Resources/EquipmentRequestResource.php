<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipmentRequestResource extends JsonResource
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
            'equipment' => [
                'id' => $this->equipment->id,
                'name' => $this->equipment->name,
                'type' => $this->equipment->type,
                'serial_number' => $this->equipment->serial_number,
                'photo_url' => $this->equipment->photo_url,
            ],
            'from_user' => $this->fromUser ? [
                'id' => $this->fromUser->id,
                'name' => $this->fromUser->name,
                'role' => $this->fromUser->role,
            ] : null, // null = warehouse
            'to_user' => [
                'id' => $this->toUser->id,
                'name' => $this->toUser->name,
                'role' => $this->toUser->role,
                'department' => $this->toUser->department,
            ],
            'from_location' => [
                'id' => $this->fromLocation->id,
                'name' => $this->fromLocation->name,
                'type' => $this->fromLocation->type,
            ],
            'to_location' => [
                'id' => $this->toLocation->id,
                'name' => $this->toLocation->name,
                'type' => $this->toLocation->type,
            ],
            'status' => $this->status,
            'reason' => $this->reason,
            'admin_notes' => $this->admin_notes,
            'processed_by' => $this->when($this->processedBy, function () {
                return [
                    'id' => $this->processedBy->id,
                    'name' => $this->processedBy->name,
                    'role' => $this->processedBy->role,
                ];
            }),
            'requested_at' => $this->requested_at->toIso8601String(),
            'processed_at' => $this->processed_at?->toIso8601String(),
            'is_pending' => $this->isPending(),
            'is_approved' => $this->isApproved(),
            'is_denied' => $this->isDenied(),
            'is_cancelled' => $this->isCancelled(),
            'is_from_warehouse' => $this->isFromWarehouse(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}