<?php

namespace App\Services;

use App\Models\EquipmentRequest;
use App\Models\EquipmentItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RequestService
{
    /**
     * Create a new equipment request
     */
    public function createRequest(array $data, User $user): EquipmentRequest
    {
        // Get equipment and current assignment
        $equipment = EquipmentItem::with('assignment')->findOrFail($data['equipment_item_id']);

        // Business rule validation
        if (!$equipment->is_active) {
            throw new \Exception('Equipment is not active');
        }

        // Users can't request equipment they already have
        if ($equipment->assignment && $equipment->assignment->user_id === $user->id) {
            throw new \Exception('You already have this equipment assigned');
        }

        // Get current assignment info
        $currentAssignment = $equipment->assignment;
        $fromUserId = $currentAssignment ? $currentAssignment->user_id : null; // null = warehouse
        $fromLocationId = $currentAssignment ? $currentAssignment->location_id : 1; // Default to main warehouse

        return EquipmentRequest::create([
            'equipment_item_id' => $data['equipment_item_id'],
            'from_user_id' => $fromUserId,
            'to_user_id' => $user->id,
            'from_location_id' => $fromLocationId,
            'to_location_id' => $data['to_location_id'],
            'reason' => $data['reason'] ?? null,
            'status' => 'pending',
            'requested_at' => now(),
        ]);
    }

    /**
     * Get pending requests with filters
     */
    public function getPendingRequests(array $filters = []): Collection
    {
        $query = EquipmentRequest::where('status', 'pending')
            ->with([
                'equipment',
                'fromUser',
                'toUser',
                'fromLocation',
                'toLocation'
            ]);

        // Apply filters
        if (isset($filters['user_id'])) {
            $query->where('to_user_id', $filters['user_id']);
        }

        if (isset($filters['equipment_id'])) {
            $query->where('equipment_item_id', $filters['equipment_id']);
        }

        return $query->orderBy('requested_at', 'desc')->get();
    }

    /**
     * Get requests by user
     */
    public function getRequestsByUser(User $user, array $filters = []): Collection
    {
        $query = EquipmentRequest::where('to_user_id', $user->id)
            ->with([
                'equipment',
                'fromUser',
                'toUser',
                'fromLocation',
                'toLocation',
                'processedBy'
            ]);

        // Filter by status if provided
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('requested_at', 'desc')->get();
    }

    /**
     * Get requests by equipment
     */
    public function getRequestsByEquipment(EquipmentItem $equipment): Collection
    {
        return EquipmentRequest::where('equipment_item_id', $equipment->id)
            ->with([
                'fromUser',
                'toUser',
                'fromLocation',
                'toLocation',
                'processedBy'
            ])
            ->orderBy('requested_at', 'desc')
            ->get();
    }

    /**
     * Approve a request
     */
    public function approveRequest(EquipmentRequest $request, User $admin, ?string $adminNotes = null): EquipmentRequest
    {
        if (!$request->isPending()) {
            throw new \Exception('Can only approve pending requests');
        }

        return DB::transaction(function () use ($request, $admin, $adminNotes) {
            // Update request status
            $request->update([
                'status' => 'approved',
                'admin_notes' => $adminNotes,
                'processed_by_user_id' => $admin->id,
                'processed_at' => now(),
            ]);

            return $request->load([
                'equipment',
                'fromUser',
                'toUser',
                'fromLocation',
                'toLocation',
                'processedBy'
            ]);
        });
    }

    /**
     * Deny a request
     */
    public function denyRequest(EquipmentRequest $request, User $admin, string $reason): EquipmentRequest
    {
        if (!$request->isPending()) {
            throw new \Exception('Can only deny pending requests');
        }

        $request->update([
            'status' => 'denied',
            'admin_notes' => $reason,
            'processed_by_user_id' => $admin->id,
            'processed_at' => now(),
        ]);

        return $request->load([
            'equipment',
            'fromUser',
            'toUser',
            'fromLocation',
            'toLocation',
            'processedBy'
        ]);
    }

    /**
     * Cancel a request (by the requestor)
     */
    public function cancelRequest(EquipmentRequest $request, User $user): EquipmentRequest
    {
        if ($request->to_user_id !== $user->id) {
            throw new \Exception('You can only cancel your own requests');
        }

        if (!$request->isPending()) {
            throw new \Exception('Can only cancel pending requests');
        }

        $request->update([
            'status' => 'cancelled',
            'processed_at' => now(),
        ]);

        return $request->load([
            'equipment',
            'fromUser',
            'toUser',
            'fromLocation',
            'toLocation'
        ]);
    }

    /**
     * Get request metrics for dashboard
     */
    public function getRequestMetrics(): array
    {
        return [
            'pending_count' => EquipmentRequest::where('status', 'pending')->count(),
            'approved_today' => EquipmentRequest::where('status', 'approved')
                ->whereDate('processed_at', today())
                ->count(),
            'denied_today' => EquipmentRequest::where('status', 'denied')
                ->whereDate('processed_at', today())
                ->count(),
            'total_this_month' => EquipmentRequest::whereYear('requested_at', now()->year)
                ->whereMonth('requested_at', now()->month)
                ->count(),
        ];
    }

    /**
     * Clean up old processed requests (older than specified days)
     */
    public function cleanupProcessedRequests(int $daysOld = 90): int
    {
        return EquipmentRequest::whereIn('status', ['approved', 'denied', 'cancelled'])
            ->where('processed_at', '<', now()->subDays($daysOld))
            ->delete();
    }
}