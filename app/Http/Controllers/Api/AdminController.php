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
                'total_families' => User::where('role', 'family')->count(),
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
            'role' => 'required|in:admin,family,caregiver',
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
            'role' => 'sometimes|in:admin,family,caregiver',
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
                    'family' => User::where('role', 'family')->count(),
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
