<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EquipmentRequestResource;
use App\Models\EquipmentRequest;
use App\Services\RequestService;
use App\Services\MovementService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RequestController extends Controller
{
    protected RequestService $requestService;
    protected MovementService $movementService;

    public function __construct(RequestService $requestService, MovementService $movementService)
    {
        $this->requestService = $requestService;
        $this->movementService = $movementService;
    }

    /**
     * Display a listing of requests
     */
    public function index(Request $request): JsonResponse
    {
        $filters = [];

        // Apply filters from request parameters
        if ($request->has('status')) {
            $filters['status'] = $request->status;
        }

        if ($request->has('equipment_id')) {
            $filters['equipment_id'] = $request->equipment_id;
        }

        // Default pagination to 10 items per page for requests, allow override (max 50)
        $perPage = min((int) $request->get('per_page', 10), 50);

        // Admin can see all, users can only see their own requests
        if ($request->user()->isAdmin()) {
            // Admin - get all requests based on filters
            if ($request->has('user_id')) {
                $filters['user_id'] = $request->user_id;
            }

            $query = EquipmentRequest::query()
                ->with([
                    'equipment',
                    'fromUser',
                    'toUser',
                    'fromLocation',
                    'toLocation',
                    'processedBy'
                ]);

            if (isset($filters['status'])) {
                $query->where('status', $filters['status']);
            }
            if (isset($filters['user_id'])) {
                $query->where('to_user_id', $filters['user_id']);
            }
            if (isset($filters['equipment_id'])) {
                $query->where('equipment_item_id', $filters['equipment_id']);
            }

            // Add search functionality
            if ($request->has('search')) {
                $query->where(function($q) use ($request) {
                    $q->whereHas('equipment', function($eq) use ($request) {
                        $eq->where('name', 'LIKE', '%' . $request->search . '%')
                           ->orWhere('serial_number', 'LIKE', '%' . $request->search . '%');
                    })
                    ->orWhere('reason', 'LIKE', '%' . $request->search . '%')
                    ->orWhereHas('toUser', function($user) use ($request) {
                        $user->where('name', 'LIKE', '%' . $request->search . '%');
                    });
                });
            }

            $requests = $query->orderBy('requested_at', 'desc')->paginate($perPage);
        } else {
            // Regular user - only their own requests (convert service result to paginator)
            $allRequests = $this->requestService->getRequestsByUser($request->user(), $filters);

            // Apply search to collection if provided
            if ($request->has('search')) {
                $searchTerm = strtolower($request->search);
                $allRequests = $allRequests->filter(function($req) use ($searchTerm) {
                    return str_contains(strtolower($req->equipment->name ?? ''), $searchTerm) ||
                           str_contains(strtolower($req->equipment->serial_number ?? ''), $searchTerm) ||
                           str_contains(strtolower($req->reason ?? ''), $searchTerm);
                });
            }

            // Manual pagination for user requests
            $page = $request->input('page', 1);
            $requests = new \Illuminate\Pagination\LengthAwarePaginator(
                $allRequests->forPage($page, $perPage),
                $allRequests->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }

        return response()->json([
            'success' => true,
            'data' => EquipmentRequestResource::collection($requests->items()),
            'meta' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
                'from' => $requests->firstItem(),
                'to' => $requests->lastItem(),
                'has_more_pages' => $requests->hasMorePages(),
            ]
        ]);
    }

    /**
     * Store a newly created request
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'equipment_item_id' => 'required|exists:equipment_items,id',
            'to_location_id' => 'required|exists:locations,id',
            'reason' => 'nullable|string',
        ]);

        try {
            $equipmentRequest = $this->requestService->createRequest($validated, $request->user());

            $equipmentRequest->load([
                'equipment',
                'fromUser',
                'toUser',
                'fromLocation',
                'toLocation'
            ]);

            return response()->json([
                'success' => true,
                'data' => new EquipmentRequestResource($equipmentRequest),
                'message' => 'Request created successfully'
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Display the specified request
     */
    public function show(string $id): JsonResponse
    {
        $equipmentRequest = EquipmentRequest::with([
            'equipment',
            'fromUser',
            'toUser',
            'fromLocation',
            'toLocation',
            'processedBy'
        ])->find($id);

        if (!$equipmentRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Request not found'
            ], 404);
        }

        // Users can only see their own requests, admins can see all
        if (!request()->user()->isAdmin() && $equipmentRequest->to_user_id !== request()->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => new EquipmentRequestResource($equipmentRequest)
        ]);
    }

    /**
     * Update the specified request (only for cancellation by requestor)
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $equipmentRequest = EquipmentRequest::find($id);

        if (!$equipmentRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Request not found'
            ], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:cancelled',
        ]);

        try {
            $equipmentRequest = $this->requestService->cancelRequest($equipmentRequest, $request->user());

            return response()->json([
                'success' => true,
                'data' => new EquipmentRequestResource($equipmentRequest),
                'message' => 'Request cancelled successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Remove the specified request (admin only)
     */
    public function destroy(string $id): JsonResponse
    {
        if (!request()->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied - admin only'
            ], 403);
        }

        $equipmentRequest = EquipmentRequest::find($id);

        if (!$equipmentRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Request not found'
            ], 404);
        }

        // Only allow deletion of processed requests
        if ($equipmentRequest->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete pending requests - process them first'
            ], 400);
        }

        $equipmentRequest->delete();

        return response()->json([
            'success' => true,
            'message' => 'Request deleted successfully'
        ]);
    }

    /**
     * Approve a request and execute equipment movement (admin only)
     */
    public function approve(Request $request, string $id): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied - admin only'
            ], 403);
        }

        $equipmentRequest = EquipmentRequest::with([
            'equipment.assignment',
            'fromUser',
            'toUser',
            'fromLocation',
            'toLocation'
        ])->find($id);

        if (!$equipmentRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Request not found'
            ], 404);
        }

        $validated = $request->validate([
            'admin_notes' => 'nullable|string',
        ]);

        try {
            // Approve the request using service
            $approvedRequest = $this->requestService->approveRequest(
                $equipmentRequest,
                $request->user(),
                $validated['admin_notes'] ?? null
            );

            // Execute the movement using service
            $movement = $this->movementService->executeRequestMovement(
                $approvedRequest,
                $request->user(),
                $validated['admin_notes'] ?? null
            );

            return response()->json([
                'success' => true,
                'data' => new EquipmentRequestResource($approvedRequest),
                'message' => 'Request approved and equipment assigned successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Deny a request (admin only)
     */
    public function deny(Request $request, string $id): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied - admin only'
            ], 403);
        }

        $equipmentRequest = EquipmentRequest::find($id);

        if (!$equipmentRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Request not found'
            ], 404);
        }

        $validated = $request->validate([
            'admin_notes' => 'required|string|min:10', // Require reason for denial
        ]);

        try {
            $deniedRequest = $this->requestService->denyRequest(
                $equipmentRequest,
                $request->user(),
                $validated['admin_notes']
            );

            return response()->json([
                'success' => true,
                'data' => new EquipmentRequestResource($deniedRequest),
                'message' => 'Request denied successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
}