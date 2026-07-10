<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Elderly;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\Transaction;
use App\Models\Activity;
use App\Models\Visit;
use App\Models\CaregiverTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // ==========================================
    // DASHBOARD
    // ==========================================

    /**
     * Dashboard statistics
     */
    public function dashboard()
    {
        try {
            $stats = [
                'total_users' => User::count(),
                'total_customers' => User::where('role', 'customer')->count(),
                'total_caregivers' => User::where('role', 'caregiver')->count(),
                'total_elderly' => Elderly::count(),
                'total_transactions' => Transaction::sum('amount'),
                'total_revenue' => Transaction::where('status', 'completed')->sum('amount'),
                'active_subscriptions' => Subscription::where('status', 'active')->count(),
                'total_visits' => Visit::count(),
                'pending_transactions' => Transaction::where('status', 'pending')->count(),
                'recent_transactions' => Transaction::with(['user', 'elderly'])
                    ->latest()
                    ->limit(10)
                    ->get(),
                'recent_users' => User::latest()->limit(5)->get(),
                'monthly_revenue' => Transaction::where('status', 'completed')
                    ->whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->sum('amount'),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Dashboard statistics retrieved successfully',
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve dashboard statistics',
                'data' => null,
            ], 500);
        }
    }

    // ==========================================
    // USER MANAGEMENT
    // ==========================================

    /**
     * List all users
     */
    public function userIndex(Request $request)
    {
        try {
            $query = User::query();

            // Filters
            if ($request->has('role')) {
                $query->where('role', $request->role);
            }
            if ($request->has('is_active')) {
                $query->where('is_active', $request->boolean('is_active'));
            }
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            $users = $query->latest()->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'message' => 'Users retrieved successfully',
                'data' => $users,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve users',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Create user
     */
    public function userStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,customer,caregiver',
            'is_active' => 'nullable|boolean',
            'address' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => $request->password,
                'role' => $request->role,
                'is_active' => $request->get('is_active', true),
                'address' => $request->address,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'User created successfully',
                'data' => $user,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create user',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Show user detail
     */
    public function userShow($id)
    {
        try {
            $user = User::with(['elderlies', 'transactions', 'activities'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'User details retrieved successfully',
                'data' => $user,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
                'data' => null,
            ], 404);
        }
    }

    /**
     * Update user
     */
    public function userUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $id,
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:8',
            'role' => 'sometimes|in:admin,customer,caregiver',
            'is_active' => 'nullable|boolean',
            'address' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $user = User::findOrFail($id);

            $data = $request->except(['password']);
            if ($request->filled('password')) {
                $data['password'] = $request->password;
            }

            $user->update($data);

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully',
                'data' => $user->fresh(),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update user',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Delete user
     */
    public function userDestroy($id)
    {
        try {
            $user = User::findOrFail($id);

            if ($user->isAdmin()) {
                $adminCount = User::where('role', 'admin')->count();
                if ($adminCount <= 1) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cannot delete the last admin user',
                        'data' => null,
                    ], 400);
                }
            }

            $user->delete();

            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully',
                'data' => null,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete user',
                'data' => null,
            ], 500);
        }
    }

    // ==========================================
    // TRANSACTION MANAGEMENT
    // ==========================================

    /**
     * List all transactions
     */
    public function transactionIndex(Request $request)
    {
        try {
            $query = Transaction::with(['user', 'elderly', 'subscription.package']);

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }
            if ($request->has('type')) {
                $query->where('type', $request->type);
            }
            if ($request->has('date_from')) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }
            if ($request->has('date_to')) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            $transactions = $query->latest()->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'message' => 'Transactions retrieved successfully',
                'data' => $transactions,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve transactions',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Show transaction detail
     */
    public function transactionShow($id)
    {
        try {
            $transaction = Transaction::with(['user', 'elderly', 'subscription.package'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Transaction details retrieved successfully',
                'data' => $transaction,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction not found',
                'data' => null,
            ], 404);
        }
    }

    /**
     * Update transaction status
     */
    public function transactionUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,completed,cancelled,refunded',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $transaction = Transaction::findOrFail($id);
            $transaction->update([
                'status' => $request->status,
                'paid_at' => $request->status === 'completed' ? now() : $transaction->paid_at,
            ]);

            // If transaction completed, activate subscription
            if ($request->status === 'completed' && $transaction->subscription_id) {
                $transaction->subscription->update(['status' => 'active']);
            }

            return response()->json([
                'success' => true,
                'message' => 'Transaction updated successfully',
                'data' => $transaction->fresh()->load(['user', 'elderly', 'subscription']),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update transaction',
                'data' => null,
            ], 500);
        }
    }

    // ==========================================
    // PACKAGE MANAGEMENT
    // ==========================================

    /**
     * List all packages
     */
    public function packageIndex()
    {
        try {
            $packages = SubscriptionPackage::withCount('subscriptions')
                ->orderBy('sort_order')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Packages retrieved successfully',
                'data' => $packages,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve packages',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Create package
     */
    public function packageStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_days' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'features' => 'nullable|array',
            'is_active' => 'nullable|boolean',
            'max_elderly' => 'nullable|integer|min:1',
            'sort_order' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $package = SubscriptionPackage::create($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Package created successfully',
                'data' => $package,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create package',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Update package
     */
    public function packageUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'duration_days' => 'sometimes|integer|min:1',
            'price' => 'sometimes|numeric|min:0',
            'features' => 'nullable|array',
            'is_active' => 'nullable|boolean',
            'max_elderly' => 'nullable|integer|min:1',
            'sort_order' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $package = SubscriptionPackage::findOrFail($id);
            $package->update($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Package updated successfully',
                'data' => $package->fresh(),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Package not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update package',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Delete package
     */
    public function packageDestroy($id)
    {
        try {
            $package = SubscriptionPackage::findOrFail($id);

            if ($package->subscriptions()->where('status', 'active')->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete package with active subscriptions',
                    'data' => null,
                ], 400);
            }

            $package->delete();

            return response()->json([
                'success' => true,
                'message' => 'Package deleted successfully',
                'data' => null,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Package not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete package',
                'data' => null,
            ], 500);
        }
    }

    // ==========================================
    // CAREGIVER MANAGEMENT
    // ==========================================

    /**
     * Register a new caregiver (admin only)
     */
    public function registerCaregiver(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8',
            'specialization' => 'nullable|string|max:255',
            'address' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => $request->password,
                'role' => 'caregiver',
                'is_active' => true,
                'address' => $request->address,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Caregiver registered successfully',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'specialization' => $request->specialization,
                    'created_at' => $user->created_at,
                ],
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to register caregiver',
                'data' => null,
            ], 500);
        }
    }

    /**
     * List all caregivers (admin only)
     */
    public function listCaregivers(Request $request)
    {
        try {
            $query = User::where('role', 'caregiver');

            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            if ($request->has('is_active')) {
                $query->where('is_active', $request->boolean('is_active'));
            }

            $caregivers = $query->latest()->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'message' => 'Caregivers retrieved successfully',
                'data' => $caregivers,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve caregivers',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Update caregiver information (admin only)
     */
    public function updateCaregiver(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $id,
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:8',
            'specialization' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'address' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $user = User::where('role', 'caregiver')->findOrFail($id);

            $data = $request->except(['password', 'specialization']);
            if ($request->filled('password')) {
                $data['password'] = $request->password;
            }

            $user->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Caregiver updated successfully',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'specialization' => $request->specialization,
                ],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Caregiver not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update caregiver',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Delete caregiver (admin only)
     */
    public function deleteCaregiver($id)
    {
        try {
            $user = User::where('role', 'caregiver')->findOrFail($id);

            $user->delete();

            return response()->json([
                'success' => true,
                'message' => 'Caregiver removed successfully',
                'data' => null,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Caregiver not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove caregiver',
                'data' => null,
            ], 500);
        }
    }

    // ==========================================
    // CAREGIVER TASK MANAGEMENT
    // ==========================================

    /**
     * List all caregiver tasks (admin)
     */
    public function taskIndex(Request $request)
    {
        try {
            $query = CaregiverTask::with(['caregiver', 'elderly', 'assignedBy']);

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }
            if ($request->has('caregiver_id')) {
                $query->where('caregiver_id', $request->caregiver_id);
            }
            if ($request->has('elderly_id')) {
                $query->where('elderly_id', $request->elderly_id);
            }
            if ($request->has('task_type')) {
                $query->where('task_type', $request->task_type);
            }
            if ($request->has('priority')) {
                $query->where('priority', $request->priority);
            }
            if ($request->has('date_from')) {
                $query->whereDate('scheduled_date', '>=', $request->date_from);
            }
            if ($request->has('date_to')) {
                $query->whereDate('scheduled_date', '<=', $request->date_to);
            }
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            $tasks = $query->latest()->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'message' => 'Tasks retrieved successfully',
                'data' => $tasks,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve tasks',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Create/assign a task to a caregiver (admin)
     */
    public function taskStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'caregiver_id' => 'required|exists:users,id',
            'elderly_id' => 'required|exists:elderlies,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'task_type' => 'required|in:daily_care,medical,exercise,meal,hygiene,companionship,other',
            'priority' => 'required|in:low,medium,high,urgent',
            'scheduled_date' => 'required|date',
            'scheduled_time' => 'nullable|date_format:H:i',
            'due_date' => 'nullable|date|after_or_equal:scheduled_date',
            'notes' => 'nullable|string',
            'is_recurring' => 'nullable|boolean',
            'recurrence_pattern' => 'nullable|in:daily,weekly,monthly',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        // Verify caregiver role
        $caregiver = User::findOrFail($request->caregiver_id);
        if (!$caregiver->isCaregiver()) {
            return response()->json([
                'success' => false,
                'message' => 'Selected user is not a caregiver',
                'data' => null,
            ], 422);
        }

        try {
            $task = CaregiverTask::create([
                'caregiver_id' => $request->caregiver_id,
                'elderly_id' => $request->elderly_id,
                'assigned_by' => auth()->id(),
                'title' => $request->title,
                'description' => $request->description,
                'task_type' => $request->task_type,
                'priority' => $request->priority,
                'status' => 'pending',
                'scheduled_date' => $request->scheduled_date,
                'scheduled_time' => $request->scheduled_time,
                'due_date' => $request->due_date,
                'notes' => $request->notes,
                'is_recurring' => $request->get('is_recurring', false),
                'recurrence_pattern' => $request->recurrence_pattern,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Task assigned successfully',
                'data' => $task->load(['caregiver', 'elderly', 'assignedBy']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to assign task',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Show task detail (admin)
     */
    public function taskShow($id)
    {
        try {
            $task = CaregiverTask::with(['caregiver', 'elderly', 'assignedBy'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Task details retrieved successfully',
                'data' => $task,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found',
                'data' => null,
            ], 404);
        }
    }

    /**
     * Update task (admin)
     */
    public function taskUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'caregiver_id' => 'sometimes|exists:users,id',
            'elderly_id' => 'sometimes|exists:elderlies,id',
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'task_type' => 'sometimes|in:daily_care,medical,exercise,meal,hygiene,companionship,other',
            'priority' => 'sometimes|in:low,medium,high,urgent',
            'status' => 'sometimes|in:pending,in_progress,completed,cancelled',
            'scheduled_date' => 'sometimes|date',
            'scheduled_time' => 'nullable|date_format:H:i',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'is_recurring' => 'nullable|boolean',
            'recurrence_pattern' => 'nullable|in:daily,weekly,monthly',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $task = CaregiverTask::findOrFail($id);

            // If changing caregiver, verify role
            if ($request->has('caregiver_id')) {
                $caregiver = User::findOrFail($request->caregiver_id);
                if (!$caregiver->isCaregiver()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Selected user is not a caregiver',
                        'data' => null,
                    ], 422);
                }
            }

            $data = $request->only([
                'caregiver_id', 'elderly_id', 'title', 'description',
                'task_type', 'priority', 'status', 'scheduled_date',
                'scheduled_time', 'due_date', 'notes', 'is_recurring',
                'recurrence_pattern',
            ]);

            // Auto-set timestamps based on status changes
            if ($request->has('status')) {
                if ($request->status === 'in_progress' && !$task->started_at) {
                    $data['started_at'] = now();
                }
                if ($request->status === 'completed' && !$task->completed_at) {
                    $data['completed_at'] = now();
                }
            }

            $task->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Task updated successfully',
                'data' => $task->fresh()->load(['caregiver', 'elderly', 'assignedBy']),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update task',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Delete task (admin)
     */
    public function taskDestroy($id)
    {
        try {
            $task = CaregiverTask::findOrFail($id);
            $task->delete();

            return response()->json([
                'success' => true,
                'message' => 'Task deleted successfully',
                'data' => null,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete task',
                'data' => null,
            ], 500);
        }
    }

    // ==========================================
    // REPORTS
    // ==========================================

    /**
     * Revenue report
     */
    public function reportRevenue(Request $request)
    {
        try {
            $dateFrom = $request->get('date_from', now()->subMonth()->format('Y-m-d'));
            $dateTo = $request->get('date_to', now()->format('Y-m-d'));

            $dailyRevenue = Transaction::where('status', 'completed')
                ->whereBetween('paid_at', [$dateFrom, $dateTo . ' 23:59:59'])
                ->select(
                    DB::raw('DATE(paid_at) as date'),
                    DB::raw('SUM(amount) as total'),
                    DB::raw('COUNT(*) as count')
                )
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $totalRevenue = Transaction::where('status', 'completed')
                ->whereBetween('paid_at', [$dateFrom, $dateTo . ' 23:59:59'])
                ->sum('amount');

            return response()->json([
                'success' => true,
                'message' => 'Revenue report retrieved successfully',
                'data' => [
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                    'total_revenue' => $totalRevenue,
                    'daily_revenue' => $dailyRevenue,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve revenue report',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Users report
     */
    public function reportUsers()
    {
        try {
            $data = [
                'total_users' => User::count(),
                'by_role' => [
                    'admin' => User::where('role', 'admin')->count(),
                    'customer' => User::where('role', 'customer')->count(),
                    'caregiver' => User::where('role', 'caregiver')->count(),
                ],
                'active_users' => User::where('is_active', true)->count(),
                'inactive_users' => User::where('is_active', false)->count(),
                'new_users_this_month' => User::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
                'new_users_today' => User::whereDate('created_at', today())->count(),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Users report retrieved successfully',
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve users report',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Subscriptions report
     */
    public function reportSubscriptions()
    {
        try {
            $data = [
                'total_subscriptions' => Subscription::count(),
                'active_subscriptions' => Subscription::where('status', 'active')->count(),
                'expired_subscriptions' => Subscription::where('status', 'expired')->count(),
                'cancelled_subscriptions' => Subscription::where('status', 'cancelled')->count(),
                'pending_subscriptions' => Subscription::where('status', 'pending')->count(),
                'total_revenue' => Transaction::where('status', 'completed')
                    ->where('type', 'subscription')
                    ->sum('amount'),
                'popular_packages' => SubscriptionPackage::withCount(['subscriptions'])
                    ->orderByDesc('subscriptions_count')
                    ->get(),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Subscriptions report retrieved successfully',
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve subscriptions report',
                'data' => null,
            ], 500);
        }
    }
}
