<?php

namespace App\Services;

use App\Models\EquipmentItem;
use App\Models\EquipmentMovement;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class HistoryService
{
    /**
     * Get complete equipment movement history
     */
    public function getEquipmentHistory(EquipmentItem $equipment, array $dateRange = []): Collection
    {
        $query = EquipmentMovement::where('equipment_item_id', $equipment->id)
            ->with([
                'request',
                'fromUser',
                'fromLocation',
                'toUser',
                'toLocation',
                'movedBy'
            ]);

        // Apply date range filter
        if (isset($dateRange['from'])) {
            $query->where('moved_at', '>=', $dateRange['from']);
        }

        if (isset($dateRange['to'])) {
            $query->where('moved_at', '<=', $dateRange['to']);
        }

        return $query->orderBy('moved_at', 'desc')->get();
    }

    /**
     * Get user movement history (equipment they've been involved with)
     */
    public function getUserMovementHistory(User $user, array $dateRange = []): Collection
    {
        $query = EquipmentMovement::where(function($q) use ($user) {
            $q->where('from_user_id', $user->id)
              ->orWhere('to_user_id', $user->id);
        })
        ->with([
            'equipment',
            'request',
            'fromUser',
            'fromLocation',
            'toUser',
            'toLocation',
            'movedBy'
        ]);

        // Apply date range filter
        if (isset($dateRange['from'])) {
            $query->where('moved_at', '>=', $dateRange['from']);
        }

        if (isset($dateRange['to'])) {
            $query->where('moved_at', '<=', $dateRange['to']);
        }

        return $query->orderBy('moved_at', 'desc')->get();
    }

    /**
     * Get location activity (equipment movements in/out)
     */
    public function getLocationActivity(Location $location, array $dateRange = []): Collection
    {
        $query = EquipmentMovement::where(function($q) use ($location) {
            $q->where('from_location_id', $location->id)
              ->orWhere('to_location_id', $location->id);
        })
        ->with([
            'equipment',
            'request',
            'fromUser',
            'fromLocation',
            'toUser',
            'toLocation',
            'movedBy'
        ]);

        // Apply date range filter
        if (isset($dateRange['from'])) {
            $query->where('moved_at', '>=', $dateRange['from']);
        }

        if (isset($dateRange['to'])) {
            $query->where('moved_at', '<=', $dateRange['to']);
        }

        return $query->orderBy('moved_at', 'desc')->get();
    }

    /**
     * Generate comprehensive movement report
     */
    public function generateMovementReport(array $filters = []): array
    {
        $query = EquipmentMovement::query()
            ->with(['equipment', 'fromUser', 'toUser', 'fromLocation', 'toLocation']);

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

        if (isset($filters['location_id'])) {
            $locationId = $filters['location_id'];
            $query->where(function($q) use ($locationId) {
                $q->where('from_location_id', $locationId)
                  ->orWhere('to_location_id', $locationId);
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

        $movements = $query->orderBy('moved_at', 'desc')->get();

        return [
            'summary' => [
                'total_movements' => $movements->count(),
                'by_type' => $movements->groupBy('movement_type')->map->count(),
                'unique_equipment' => $movements->pluck('equipment_item_id')->unique()->count(),
                'unique_users' => $movements->flatMap(function($movement) {
                    return [$movement->from_user_id, $movement->to_user_id];
                })->filter()->unique()->count(),
            ],
            'movements' => $movements,
            'generated_at' => now(),
            'filters_applied' => $filters
        ];
    }

    /**
     * Get equipment utilization metrics
     */
    public function getEquipmentUtilization(array $dateRange = []): array
    {
        $fromDate = isset($dateRange['from']) ? Carbon::parse($dateRange['from']) : now()->subMonth();
        $toDate = isset($dateRange['to']) ? Carbon::parse($dateRange['to']) : now();

        // Get all movements in date range
        $movements = EquipmentMovement::whereBetween('moved_at', [$fromDate, $toDate])
            ->with('equipment')
            ->get();

        $utilizationData = [];

        $movements->groupBy('equipment_item_id')->each(function($equipmentMovements, $equipmentId) use (&$utilizationData) {
            $equipment = $equipmentMovements->first()->equipment;
            $movementCount = $equipmentMovements->count();

            // Calculate time in different states
            $warehouseTime = 0;
            $userTime = 0;
            $maintenanceTime = 0;

            // This is a simplified calculation - in a real system you'd want more sophisticated time tracking
            foreach ($equipmentMovements as $movement) {
                if ($movement->isToWarehouse()) {
                    $warehouseTime++;
                } elseif ($movement->movement_type === 'maintenance') {
                    $maintenanceTime++;
                } else {
                    $userTime++;
                }
            }

            $utilizationData[] = [
                'equipment_id' => $equipmentId,
                'equipment_name' => $equipment->name,
                'equipment_type' => $equipment->type,
                'total_movements' => $movementCount,
                'warehouse_time_ratio' => $movementCount > 0 ? $warehouseTime / $movementCount : 0,
                'user_time_ratio' => $movementCount > 0 ? $userTime / $movementCount : 0,
                'maintenance_time_ratio' => $movementCount > 0 ? $maintenanceTime / $movementCount : 0,
                'utilization_score' => $movementCount > 0 ? ($userTime / $movementCount) * 100 : 0,
            ];
        });

        return [
            'date_range' => [
                'from' => $fromDate->toDateString(),
                'to' => $toDate->toDateString(),
            ],
            'equipment_utilization' => collect($utilizationData)->sortByDesc('utilization_score')->values()->all(),
            'summary' => [
                'total_equipment_tracked' => count($utilizationData),
                'average_utilization' => collect($utilizationData)->avg('utilization_score'),
                'highest_utilization' => collect($utilizationData)->max('utilization_score'),
                'lowest_utilization' => collect($utilizationData)->min('utilization_score'),
            ]
        ];
    }

    /**
     * Export movement data as CSV
     */
    public function exportMovementData(array $filters = []): string
    {
        $movements = $this->generateMovementReport($filters)['movements'];

        $csvData = "Date,Equipment,Type,From User,From Location,To User,To Location,Movement Type,Notes,Moved By\n";

        foreach ($movements as $movement) {
            $csvData .= sprintf(
                "%s,%s,%s,%s,%s,%s,%s,%s,%s,%s\n",
                $movement->moved_at->format('Y-m-d H:i:s'),
                '"' . str_replace('"', '""', $movement->equipment->name) . '"',
                $movement->equipment->type,
                $movement->fromUser ? '"' . str_replace('"', '""', $movement->fromUser->name) . '"' : 'Warehouse',
                '"' . str_replace('"', '""', $movement->fromLocation->name) . '"',
                $movement->toUser ? '"' . str_replace('"', '""', $movement->toUser->name) . '"' : 'Warehouse',
                '"' . str_replace('"', '""', $movement->toLocation->name) . '"',
                $movement->movement_type,
                '"' . str_replace('"', '""', $movement->notes ?? '') . '"',
                '"' . str_replace('"', '""', $movement->movedBy->name) . '"'
            );
        }

        return $csvData;
    }

    /**
     * Get movement timeline for visualization
     */
    public function getMovementTimeline(array $filters = []): array
    {
        $movements = $this->generateMovementReport($filters)['movements'];

        return $movements->map(function($movement) {
            return [
                'date' => $movement->moved_at->toISOString(),
                'equipment_name' => $movement->equipment->name,
                'equipment_type' => $movement->equipment->type,
                'from' => $movement->fromUser ? $movement->fromUser->name : 'Warehouse',
                'to' => $movement->toUser ? $movement->toUser->name : 'Warehouse',
                'from_location' => $movement->fromLocation->name,
                'to_location' => $movement->toLocation->name,
                'type' => $movement->movement_type,
                'summary' => $movement->getSummary(),
            ];
        })->values()->all();
    }
}