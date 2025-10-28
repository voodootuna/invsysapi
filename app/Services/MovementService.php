<?php

namespace App\Services;

use App\Models\EquipmentItem;
use App\Models\EquipmentAssignment;
use App\Models\EquipmentMovement;
use App\Models\EquipmentRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class MovementService
{
    /**
     * Execute a direct equipment movement (admin only)
     */
    public function executeDirectMovement(array $data, User $admin): EquipmentMovement
    {
        $equipment = EquipmentItem::with('assignment')->findOrFail($data['equipment_item_id']);

        $currentAssignment = $equipment->assignment;
        $fromUserId = $currentAssignment ? $currentAssignment->user_id : null;
        $fromLocationId = $currentAssignment ? $currentAssignment->location_id : 1; // Default to main warehouse

        return DB::transaction(function () use ($data, $admin, $equipment, $fromUserId, $fromLocationId, $currentAssignment) {
            // Create movement record
            $movement = EquipmentMovement::create([
                'equipment_item_id' => $data['equipment_item_id'],
                'equipment_request_id' => null, // Direct movement
                'from_user_id' => $fromUserId,
                'from_location_id' => $fromLocationId,
                'to_user_id' => $data['to_user_id'] ?? null,
                'to_location_id' => $data['to_location_id'],
                'movement_type' => $data['movement_type'],
                'notes' => $data['notes'] ?? null,
                'moved_by_user_id' => $admin->id,
                'moved_at' => now(),
            ]);

            // Update equipment assignment
            if ($currentAssignment) {
                $currentAssignment->update([
                    'user_id' => $data['to_user_id'] ?? null,
                    'location_id' => $data['to_location_id'],
                    'assigned_at' => now(),
                    'assigned_by_user_id' => $admin->id,
                ]);
            } else {
                EquipmentAssignment::create([
                    'equipment_item_id' => $data['equipment_item_id'],
                    'user_id' => $data['to_user_id'] ?? null,
                    'location_id' => $data['to_location_id'],
                    'assigned_at' => now(),
                    'assigned_by_user_id' => $admin->id,
                ]);
            }

            return $movement->load([
                'equipment',
                'fromUser',
                'fromLocation',
                'toUser',
                'toLocation',
                'movedBy'
            ]);
        });
    }

    /**
     * Execute movement from approved request
     */
    public function executeRequestMovement(EquipmentRequest $request, User $admin, ?string $adminNotes = null): EquipmentMovement
    {
        return DB::transaction(function () use ($request, $admin, $adminNotes) {
            // Create movement record
            $movement = EquipmentMovement::create([
                'equipment_item_id' => $request->equipment_item_id,
                'equipment_request_id' => $request->id,
                'from_user_id' => $request->from_user_id,
                'from_location_id' => $request->from_location_id,
                'to_user_id' => $request->to_user_id,
                'to_location_id' => $request->to_location_id,
                'movement_type' => 'request_approval',
                'notes' => 'Request approved: ' . ($adminNotes ?? 'No additional notes'),
                'moved_by_user_id' => $admin->id,
                'moved_at' => now(),
            ]);

            // Update equipment assignment
            if ($request->equipment->assignment) {
                $request->equipment->assignment->update([
                    'user_id' => $request->to_user_id,
                    'location_id' => $request->to_location_id,
                    'assigned_at' => now(),
                    'assigned_by_user_id' => $admin->id,
                ]);
            } else {
                EquipmentAssignment::create([
                    'equipment_item_id' => $request->equipment_item_id,
                    'user_id' => $request->to_user_id,
                    'location_id' => $request->to_location_id,
                    'assigned_at' => now(),
                    'assigned_by_user_id' => $admin->id,
                ]);
            }

            return $movement->load([
                'equipment',
                'request',
                'fromUser',
                'fromLocation',
                'toUser',
                'toLocation',
                'movedBy'
            ]);
        });
    }

    /**
     * Get current assignment for equipment
     */
    public function getCurrentAssignment(EquipmentItem $equipment): ?EquipmentAssignment
    {
        return $equipment->assignment;
    }

    /**
     * Validate if movement is allowed
     */
    public function validateMovement(EquipmentItem $equipment, ?int $toUserId, int $toLocationId): array
    {
        $errors = [];

        if (!$equipment->is_active) {
            $errors[] = 'Equipment is not active';
        }

        // Check if equipment is in maintenance status
        if ($equipment->status && $equipment->status->status === 'maintenance') {
            $errors[] = 'Equipment is currently in maintenance';
        }

        // Check if equipment is broken
        if ($equipment->status && $equipment->status->status === 'broken') {
            $errors[] = 'Equipment is marked as broken';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Get movements with filters
     */
    public function getMovements(array $filters = []): Collection
    {
        $query = EquipmentMovement::query()
            ->with([
                'equipment',
                'request',
                'fromUser',
                'fromLocation',
                'toUser',
                'toLocation',
                'movedBy'
            ]);

        // Apply filters
        if (isset($filters['equipment_id'])) {
            $query->where('equipment_item_id', $filters['equipment_id']);
        }

        if (isset($filters['user_id'])) {
            $userId = $filters['user_id'];
            $query->where(function($q) use ($userId) {
                $q->where('from_user_id', $userId)
                  ->orWhere('to_user_id', $userId);
            });
        }

        if (isset($filters['movement_type'])) {
            $query->where('movement_type', $filters['movement_type']);
        }

        if (isset($filters['from_date'])) {
            $query->where('moved_at', '>=', $filters['from_date']);
        }

        if (isset($filters['to_date'])) {
            $query->where('moved_at', '<=', $filters['to_date']);
        }

        return $query->orderBy('moved_at', 'desc')->get();
    }

    /**
     * Get paginated movements with filters
     */
    public function getMovementsPaginated(array $filters = [], int $perPage = 20, int $page = 1)
    {
        $query = EquipmentMovement::query()
            ->with([
                'equipment',
                'request',
                'fromUser',
                'fromLocation',
                'toUser',
                'toLocation',
                'movedBy'
            ]);

        // Apply filters
        if (isset($filters['equipment_id'])) {
            $query->where('equipment_item_id', $filters['equipment_id']);
        }

        if (isset($filters['user_id'])) {
            $userId = $filters['user_id'];
            $query->where(function($q) use ($userId) {
                $q->where('from_user_id', $userId)
                  ->orWhere('to_user_id', $userId);
            });
        }

        if (isset($filters['movement_type'])) {
            $query->where('movement_type', $filters['movement_type']);
        }

        if (isset($filters['from_date'])) {
            $query->where('moved_at', '>=', $filters['from_date']);
        }

        if (isset($filters['to_date'])) {
            $query->where('moved_at', '<=', $filters['to_date']);
        }

        // Add search functionality
        if (isset($filters['search'])) {
            $query->where(function($q) use ($filters) {
                $q->whereHas('equipment', function($eq) use ($filters) {
                    $eq->where('name', 'LIKE', '%' . $filters['search'] . '%')
                       ->orWhere('serial_number', 'LIKE', '%' . $filters['search'] . '%');
                })
                ->orWhere('reason', 'LIKE', '%' . $filters['search'] . '%')
                ->orWhereHas('fromUser', function($user) use ($filters) {
                    $user->where('name', 'LIKE', '%' . $filters['search'] . '%');
                })
                ->orWhereHas('toUser', function($user) use ($filters) {
                    $user->where('name', 'LIKE', '%' . $filters['search'] . '%');
                });
            });
        }

        return $query->orderBy('moved_at', 'desc')->paginate($perPage, ['*'], 'page', $page);
    }
}