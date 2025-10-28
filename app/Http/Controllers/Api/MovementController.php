<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EquipmentMovementResource;
use App\Models\EquipmentItem;
use App\Models\EquipmentMovement;
use App\Services\MovementService;
use App\Services\HistoryService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MovementController extends Controller
{
    protected MovementService $movementService;
    protected HistoryService $historyService;

    public function __construct(MovementService $movementService, HistoryService $historyService)
    {
        $this->movementService = $movementService;
        $this->historyService = $historyService;
    }

    /**
     * Display a listing of movements (history)
     */
    public function index(Request $request): JsonResponse
    {
        $filters = [];

        // Build filters from request
        if ($request->has('equipment_id')) {
            $filters['equipment_id'] = $request->equipment_id;
        }

        if ($request->has('user_id')) {
            $filters['user_id'] = $request->user_id;
        }

        if ($request->has('movement_type')) {
            $filters['movement_type'] = $request->movement_type;
        }

        if ($request->has('from_date')) {
            $filters['from_date'] = $request->from_date;
        }

        if ($request->has('to_date')) {
            $filters['to_date'] = $request->to_date;
        }

        if ($request->has('search')) {
            $filters['search'] = $request->search;
        }

        // Users can only see movements they're involved in (unless admin)
        if (!$request->user()->isAdmin()) {
            $filters['user_id'] = $request->user()->id;
        }

        // Add pagination support
        $perPage = min((int) $request->get('per_page', 20), 50);
        $page = $request->get('page', 1);

        $movements = $this->movementService->getMovementsPaginated($filters, $perPage, $page);

        return response()->json([
            'success' => true,
            'data' => EquipmentMovementResource::collection($movements->items()),
            'meta' => [
                'current_page' => $movements->currentPage(),
                'last_page' => $movements->lastPage(),
                'per_page' => $movements->perPage(),
                'total' => $movements->total(),
                'from' => $movements->firstItem(),
                'to' => $movements->lastItem(),
                'has_more_pages' => $movements->hasMorePages(),
            ]
        ]);
    }

    /**
     * Create a direct equipment movement (admin only)
     */
    public function store(Request $request): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied - admin only'
            ], 403);
        }

        $validated = $request->validate([
            'equipment_item_id' => 'required|exists:equipment_items,id',
            'to_user_id' => 'nullable|exists:users,id',
            'to_location_id' => 'required|exists:locations,id',
            'movement_type' => 'required|in:direct_assignment,return_to_warehouse,maintenance,repair',
            'notes' => 'nullable|string',
        ]);

        try {
            $movement = $this->movementService->executeDirectMovement($validated, $request->user());

            return response()->json([
                'success' => true,
                'data' => new EquipmentMovementResource($movement),
                'message' => 'Equipment moved successfully'
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Display the specified movement
     */
    public function show(string $id): JsonResponse
    {
        $movement = EquipmentMovement::with([
            'equipment',
            'request',
            'fromUser',
            'fromLocation',
            'toUser',
            'toLocation',
            'movedBy'
        ])->find($id);

        if (!$movement) {
            return response()->json([
                'success' => false,
                'message' => 'Movement not found'
            ], 404);
        }

        // Users can only see movements they're involved in (unless admin)
        if (!request()->user()->isAdmin()) {
            $userId = request()->user()->id;
            $isInvolved = $movement->from_user_id === $userId
                || $movement->to_user_id === $userId
                || $movement->moved_by_user_id === $userId;

            if (!$isInvolved) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied'
                ], 403);
            }
        }

        return response()->json([
            'success' => true,
            'data' => new EquipmentMovementResource($movement)
        ]);
    }

    /**
     * Get equipment history for a specific item
     */
    public function equipmentHistory(string $equipmentId): JsonResponse
    {
        $equipment = EquipmentItem::find($equipmentId);

        if (!$equipment) {
            return response()->json([
                'success' => false,
                'message' => 'Equipment not found'
            ], 404);
        }

        // Build date range from request if provided
        $dateRange = [];
        if (request()->has('from_date')) {
            $dateRange['from'] = request()->from_date;
        }
        if (request()->has('to_date')) {
            $dateRange['to'] = request()->to_date;
        }

        $movements = $this->historyService->getEquipmentHistory($equipment, $dateRange);

        return response()->json([
            'success' => true,
            'equipment' => [
                'id' => $equipment->id,
                'name' => $equipment->name,
                'type' => $equipment->type,
                'serial_number' => $equipment->serial_number,
            ],
            'movements' => EquipmentMovementResource::collection($movements),
            'count' => $movements->count()
        ]);
    }

    /**
     * Get user movement history
     */
    public function userHistory(string $userId): JsonResponse
    {
        // Users can only see their own history unless they're admin
        if (!request()->user()->isAdmin() && request()->user()->id != $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied'
            ], 403);
        }

        $user = \App\Models\User::find($userId);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        // Build date range from request if provided
        $dateRange = [];
        if (request()->has('from_date')) {
            $dateRange['from'] = request()->from_date;
        }
        if (request()->has('to_date')) {
            $dateRange['to'] = request()->to_date;
        }

        $movements = $this->historyService->getUserMovementHistory($user, $dateRange);

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
            'movements' => EquipmentMovementResource::collection($movements),
            'count' => $movements->count()
        ]);
    }
}