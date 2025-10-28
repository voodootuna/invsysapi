<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EquipmentResource;
use App\Models\EquipmentItem;
use App\Models\EquipmentAssignment;
use App\Models\EquipmentStatus;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class EquipmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = EquipmentItem::query()
            ->with(['assignment.user', 'assignment.location', 'assignment.assignedBy', 'status.reportedBy']);

        // By default, only show active equipment unless filtering for obsolete
        if (!$request->has('status_filter') || $request->status_filter !== 'obsolete') {
            $query->where('is_active', true);
        }

        // Optional filters
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('status_filter')) {
            switch ($request->status_filter) {
                case 'available':
                    // Equipment not assigned to any user (available in warehouse)
                    $query->whereDoesntHave('assignment')
                          ->orWhereHas('assignment', fn($q) => $q->whereNull('user_id'));
                    break;
                case 'assigned':
                    // Equipment assigned to a user
                    $query->whereHas('assignment', fn($q) => $q->whereNotNull('user_id'));
                    break;
                case 'warehouse':
                    // Same as available - equipment in warehouse
                    $query->whereDoesntHave('assignment')
                          ->orWhereHas('assignment', fn($q) => $q->whereNull('user_id'));
                    break;
                case 'obsolete':
                    // Inactive equipment
                    $query->where('is_active', false);
                    break;
            }
        }

        // Backward compatibility with 'available' parameter
        if ($request->has('available')) {
            $query->whereDoesntHave('assignment')
                  ->orWhereHas('assignment', fn($q) => $q->whereNull('user_id'));
        }

        // Add search functionality
        if ($request->has('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'LIKE', '%' . $request->search . '%')
                  ->orWhere('serial_number', 'LIKE', '%' . $request->search . '%')
                  ->orWhere('type', 'LIKE', '%' . $request->search . '%');
            });
        }

        // Default pagination to 15 items per page, allow override via query parameter (max 50)
        $perPage = min((int) $request->get('per_page', 15), 50);

        // Sort by latest assignment date (most recently assigned first)
        $query->leftJoin('equipment_assignments', 'equipment_items.id', '=', 'equipment_assignments.equipment_item_id')
              ->orderByDesc('equipment_assignments.assigned_at')
              ->select('equipment_items.*');

        $equipment = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => EquipmentResource::collection($equipment->items()),
            'meta' => [
                'current_page' => $equipment->currentPage(),
                'last_page' => $equipment->lastPage(),
                'per_page' => $equipment->perPage(),
                'total' => $equipment->total(),
                'from' => $equipment->firstItem(),
                'to' => $equipment->lastItem(),
                'has_more_pages' => $equipment->hasMorePages(),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:100',
            'serial_number' => 'nullable|string|unique:equipment_items,serial_number',
            'purchase_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240', // 10MB max
        ]);

        DB::beginTransaction();
        try {
            // Get default warehouse location
            $defaultWarehouse = Location::where('type', 'warehouse')
                ->where('is_active', true)
                ->orderBy('id', 'asc') // Get the first warehouse (Main Warehouse)
                ->first();

            if (!$defaultWarehouse) {
                return response()->json([
                    'success' => false,
                    'message' => 'No warehouse location found. Please create a warehouse location first.'
                ], 422);
            }

            // Handle photo upload
            $photoPath = null;
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store('equipment-photos', 'public');
            }

            // Create equipment item
            $equipment = EquipmentItem::create([
                'name' => $validated['name'],
                'type' => $validated['type'],
                'serial_number' => $validated['serial_number'] ?? null,
                'purchase_date' => $validated['purchase_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'photo_path' => $photoPath,
                'is_active' => true,
            ]);

            // Create initial assignment (to default warehouse)
            EquipmentAssignment::create([
                'equipment_item_id' => $equipment->id,
                'user_id' => null, // Warehouse assignment
                'location_id' => $defaultWarehouse->id,
                'assigned_at' => now(),
                'assigned_by_user_id' => $request->user()->id,
            ]);

            // Create initial status
            EquipmentStatus::create([
                'equipment_item_id' => $equipment->id,
                'status' => 'available',
                'reported_by_user_id' => $request->user()->id,
            ]);

            DB::commit();

            $equipment->load(['assignment.user', 'assignment.location', 'assignment.assignedBy', 'status.reportedBy']);

            return response()->json([
                'success' => true,
                'data' => new EquipmentResource($equipment),
                'message' => 'Equipment created successfully'
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create equipment',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $equipment = EquipmentItem::with([
            'assignment.user',
            'assignment.location',
            'assignment.assignedBy',
            'status.reportedBy'
        ])->find($id);

        if (!$equipment) {
            return response()->json([
                'success' => false,
                'message' => 'Equipment not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new EquipmentResource($equipment)
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $equipment = EquipmentItem::find($id);

        if (!$equipment) {
            return response()->json([
                'success' => false,
                'message' => 'Equipment not found'
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|string|max:100',
            'serial_number' => 'sometimes|nullable|string|unique:equipment_items,serial_number,' . $id,
            'purchase_date' => 'sometimes|nullable|date',
            'notes' => 'sometimes|nullable|string',
            'is_active' => 'sometimes|boolean',
            'photo' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif|max:10240', // 10MB max
        ]);

        // Handle photo upload
        if ($request->hasFile('photo')) {
            // Delete old photo if exists
            if ($equipment->photo_path) {
                \Storage::disk('public')->delete($equipment->photo_path);
            }

            $validated['photo_path'] = $request->file('photo')->store('equipment-photos', 'public');
        }

        $equipment->update($validated);

        $equipment->load(['assignment.user', 'assignment.location', 'assignment.assignedBy', 'status.reportedBy']);

        return response()->json([
            'success' => true,
            'data' => new EquipmentResource($equipment),
            'message' => 'Equipment updated successfully'
        ]);
    }

    /**
     * Remove the specified resource from storage (soft delete).
     */
    public function destroy(string $id): JsonResponse
    {
        $equipment = EquipmentItem::find($id);

        if (!$equipment) {
            return response()->json([
                'success' => false,
                'message' => 'Equipment not found'
            ], 404);
        }

        // Just mark as inactive (soft delete)
        $equipment->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Equipment deactivated successfully'
        ]);
    }

    /**
     * Update equipment status
     */
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $equipment = EquipmentItem::find($id);

        if (!$equipment) {
            return response()->json([
                'success' => false,
                'message' => 'Equipment not found'
            ], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:available,assigned,maintenance,broken,retired',
            'condition_notes' => 'nullable|string',
        ]);

        $status = EquipmentStatus::updateOrCreate(
            ['equipment_item_id' => $equipment->id],
            [
                'status' => $validated['status'],
                'condition_notes' => $validated['condition_notes'] ?? null,
                'reported_by_user_id' => $request->user()->id,
            ]
        );

        $equipment->load(['assignment.user', 'assignment.location', 'assignment.assignedBy', 'status.reportedBy']);

        return response()->json([
            'success' => true,
            'data' => new EquipmentResource($equipment),
            'message' => 'Equipment status updated successfully'
        ]);
    }
}