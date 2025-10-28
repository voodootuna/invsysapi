<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\EquipmentAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    /**
     * Display a listing of all active users
     */
    public function index(): JsonResponse
    {
        $users = User::where('is_active', true)
                     ->orderBy('name')
                     ->get();

        return response()->json([
            'success' => true,
            'data' => UserResource::collection($users),
            'count' => $users->count()
        ]);
    }

    /**
     * Get user's current equipment assignments
     */
    public function equipment(string $userId): JsonResponse
    {
        // Users can only see their own equipment unless they're admin
        if (!request()->user()->isAdmin() && request()->user()->id != $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied'
            ], 403);
        }

        $user = User::find($userId);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        $assignments = EquipmentAssignment::with(['equipmentItem', 'location'])
                                         ->where('user_id', $userId)
                                         ->get();

        $equipment = $assignments->map(function ($assignment) {
            return [
                'id' => $assignment->equipmentItem->id,
                'name' => $assignment->equipmentItem->name,
                'type' => $assignment->equipmentItem->type,
                'serial_number' => $assignment->equipmentItem->serial_number,
                'assigned_at' => $assignment->assigned_at,
                'location' => [
                    'id' => $assignment->location->id,
                    'name' => $assignment->location->name,
                    'type' => $assignment->location->type,
                ]
            ];
        });

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
            'equipment' => $equipment,
            'count' => $equipment->count()
        ]);
    }

    /**
     * Store a newly created user
     */
    public function store(Request $request): JsonResponse
    {
        // Only admins can create users
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Only admins can create users'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,employee,contractor',
            'phone' => 'nullable|string|max:20',
            'department' => 'nullable|string|max:255',
            'is_active' => 'boolean'
        ]);

        $validated['password'] = bcrypt($validated['password']);
        $user = User::create($validated);

        return response()->json([
            'success' => true,
            'data' => new UserResource($user),
            'message' => 'User created successfully'
        ], 201);
    }

    /**
     * Display the specified user
     */
    public function show(string $id): JsonResponse
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new UserResource($user)
        ]);
    }

    /**
     * Update the specified user
     */
    public function update(Request $request, string $id): JsonResponse
    {
        // Only admins can update users
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Only admins can update users'
            ], 403);
        }

        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:users,email,' . $id,
            'password' => 'nullable|string|min:8',
            'role' => 'sometimes|required|in:admin,employee,contractor',
            'phone' => 'nullable|string|max:20',
            'department' => 'nullable|string|max:255',
            'is_active' => 'boolean'
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = bcrypt($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'success' => true,
            'data' => new UserResource($user),
            'message' => 'User updated successfully'
        ]);
    }

    /**
     * Deactivate the specified user (soft delete via is_active flag)
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        // Only admins can deactivate users
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Only admins can deactivate users'
            ], 403);
        }

        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        // Don't allow deactivating yourself
        if ($user->id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot deactivate yourself'
            ], 400);
        }

        $user->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'User deactivated successfully'
        ]);
    }
}
