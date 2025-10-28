<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipmentMovementResource extends JsonResource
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
            'request' => $this->when($this->request, function () {
                return [
                    'id' => $this->request->id,
                    'status' => $this->request->status,
                    'reason' => $this->request->reason,
                ];
            }),
            'from' => [
                'user' => $this->fromUser ? [
                    'id' => $this->fromUser->id,
                    'name' => $this->fromUser->name,
                    'role' => $this->fromUser->role,
                ] : null, // null = warehouse
                'location' => [
                    'id' => $this->fromLocation->id,
                    'name' => $this->fromLocation->name,
                    'type' => $this->fromLocation->type,
                ],
            ],
            'to' => [
                'user' => $this->toUser ? [
                    'id' => $this->toUser->id,
                    'name' => $this->toUser->name,
                    'role' => $this->toUser->role,
                ] : null, // null = warehouse
                'location' => [
                    'id' => $this->toLocation->id,
                    'name' => $this->toLocation->name,
                    'type' => $this->toLocation->type,
                ],
            ],
            'movement_type' => $this->movement_type,
            'notes' => $this->notes,
            'moved_by' => [
                'id' => $this->movedBy->id,
                'name' => $this->movedBy->name,
                'role' => $this->movedBy->role,
            ],
            'moved_at' => $this->moved_at->toIso8601String(),
            'is_from_warehouse' => $this->isFromWarehouse(),
            'is_to_warehouse' => $this->isToWarehouse(),
            'is_from_request' => $this->isFromRequest(),
            'is_direct_assignment' => $this->isDirectAssignment(),
            'summary' => $this->getSummary(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}