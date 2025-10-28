<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HistoryService;
use App\Services\RequestService;
use App\Models\EquipmentItem;
use App\Models\User;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AdminController extends Controller
{
    protected HistoryService $historyService;
    protected RequestService $requestService;

    public function __construct(HistoryService $historyService, RequestService $requestService)
    {
        $this->historyService = $historyService;
        $this->requestService = $requestService;
    }

    /**
     * Get admin dashboard overview
     */
    public function dashboard(): JsonResponse
    {
        // Only allow admin access
        if (!request()->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied - admin only'
            ], 403);
        }

        // Get dashboard metrics
        $requestMetrics = $this->requestService->getRequestMetrics();

        $dashboardData = [
            'overview' => [
                'total_equipment' => EquipmentItem::count(),
                'active_equipment' => EquipmentItem::where('is_active', true)->count(),
                'assigned_equipment' => EquipmentItem::whereHas('assignment')->count(),
                'available_equipment' => EquipmentItem::where('is_active', true)
                    ->whereDoesntHave('assignment')->count(),
                'total_users' => User::where('role', '!=', 'admin')->count(),
                'total_locations' => Location::count(),
            ],
            'requests' => $requestMetrics,
            'recent_activity' => [
                'recent_movements' => array_slice($this->historyService->getMovementTimeline([]), 0, 10),
                'pending_requests' => $this->requestService->getPendingRequests()
                    ->take(5)
            ]
        ];

        return response()->json([
            'success' => true,
            'data' => $dashboardData
        ]);
    }

    /**
     * Get analytics data
     */
    public function analytics(Request $request): JsonResponse
    {
        // Only allow admin access
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied - admin only'
            ], 403);
        }

        $dateRange = [];
        if ($request->has('from_date')) {
            $dateRange['from'] = $request->from_date;
        }
        if ($request->has('to_date')) {
            $dateRange['to'] = $request->to_date;
        }

        $analyticsData = [
            'equipment_utilization' => $this->historyService->getEquipmentUtilization($dateRange),
            'movement_report' => $this->historyService->generateMovementReport([
                'from_date' => $dateRange['from'] ?? null,
                'to_date' => $dateRange['to'] ?? null,
            ]),
        ];

        return response()->json([
            'success' => true,
            'data' => $analyticsData
        ]);
    }

    /**
     * Get equipment utilization report
     */
    public function equipmentUtilization(Request $request): JsonResponse
    {
        // Only allow admin access
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied - admin only'
            ], 403);
        }

        $dateRange = [];
        if ($request->has('from_date')) {
            $dateRange['from'] = $request->from_date;
        }
        if ($request->has('to_date')) {
            $dateRange['to'] = $request->to_date;
        }

        $utilization = $this->historyService->getEquipmentUtilization($dateRange);

        return response()->json([
            'success' => true,
            'data' => $utilization
        ]);
    }

    /**
     * Get movement analytics
     */
    public function movementAnalytics(Request $request): JsonResponse
    {
        // Only allow admin access
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied - admin only'
            ], 403);
        }

        $filters = [];

        // Apply filters from request
        if ($request->has('equipment_id')) {
            $filters['equipment_id'] = $request->equipment_id;
        }
        if ($request->has('user_id')) {
            $filters['user_id'] = $request->user_id;
        }
        if ($request->has('location_id')) {
            $filters['location_id'] = $request->location_id;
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

        $report = $this->historyService->generateMovementReport($filters);

        return response()->json([
            'success' => true,
            'data' => $report
        ]);
    }

    /**
     * Get user activity reports
     */
    public function userActivityReport(Request $request): JsonResponse
    {
        // Only allow admin access
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied - admin only'
            ], 403);
        }

        $dateRange = [];
        if ($request->has('from_date')) {
            $dateRange['from'] = $request->from_date;
        }
        if ($request->has('to_date')) {
            $dateRange['to'] = $request->to_date;
        }

        // Get all users and their movement history
        $users = User::where('role', '!=', 'admin')->get();
        $userReports = [];

        foreach ($users as $user) {
            $movements = $this->historyService->getUserMovementHistory($user, $dateRange);
            $userReports[] = [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role,
                ],
                'activity_summary' => [
                    'total_movements' => $movements->count(),
                    'equipment_received' => $movements->where('to_user_id', $user->id)->count(),
                    'equipment_returned' => $movements->where('from_user_id', $user->id)->count(),
                    'last_activity' => $movements->first()?->moved_at?->format('Y-m-d H:i:s'),
                ],
                'recent_movements' => $movements->take(5)->values()
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'date_range' => $dateRange,
                'user_reports' => $userReports,
                'summary' => [
                    'total_users_with_activity' => collect($userReports)
                        ->where('activity_summary.total_movements', '>', 0)->count(),
                    'most_active_user' => collect($userReports)
                        ->sortByDesc('activity_summary.total_movements')
                        ->first()['user'] ?? null,
                ]
            ]
        ]);
    }

    /**
     * Export movement data as CSV
     */
    public function exportMovements(Request $request): JsonResponse
    {
        // Only allow admin access
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied - admin only'
            ], 403);
        }

        $filters = [];

        // Apply filters from request
        if ($request->has('equipment_id')) {
            $filters['equipment_id'] = $request->equipment_id;
        }
        if ($request->has('user_id')) {
            $filters['user_id'] = $request->user_id;
        }
        if ($request->has('from_date')) {
            $filters['from_date'] = $request->from_date;
        }
        if ($request->has('to_date')) {
            $filters['to_date'] = $request->to_date;
        }

        $csvData = $this->historyService->exportMovementData($filters);

        return response()->json([
            'success' => true,
            'data' => [
                'csv_content' => $csvData,
                'filename' => 'equipment_movements_' . now()->format('Y-m-d_H-i-s') . '.csv'
            ]
        ]);
    }
}