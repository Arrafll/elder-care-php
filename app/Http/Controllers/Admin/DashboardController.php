<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Elderly;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\Transaction;
use App\Models\Visit;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Admin Login Page
     */
    public function loginForm()
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.auth.login');
    }

    /**
     * Admin Login Process
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials)) {
            if (!Auth::user()->isAdmin()) {
                Auth::logout();
                return back()->withErrors(['email' => 'Access denied. Admin privileges required.']);
            }

            $request->session()->regenerate();
            return redirect()->intended(route('admin.dashboard'));
        }

        return back()->withErrors(['email' => 'Invalid credentials.']);
    }

    /**
     * Admin Logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }

    /**
     * Dashboard
     */
    public function index()
    {
        $stats = [
            'total_users' => User::count(),
            'total_families' => User::where('role', 'family')->count(),
            'total_caregivers' => User::where('role', 'caregiver')->count(),
            'total_elderly' => Elderly::count(),
            'total_revenue' => Transaction::where('status', 'completed')->sum('amount'),
            'active_subscriptions' => Subscription::where('status', 'active')->count(),
            'total_visits' => Visit::count(),
            'pending_transactions' => Transaction::where('status', 'pending')->count(),
            'monthly_revenue' => Transaction::where('status', 'completed')
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->sum('amount'),
        ];

        $recentTransactions = Transaction::with(['user', 'elderly'])
            ->latest()
            ->limit(10)
            ->get();

        $recentUsers = User::latest()->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'recentTransactions', 'recentUsers'));
    }

    // ==========================================
    // USER MANAGEMENT
    // ==========================================

    public function users(Request $request)
    {
        $query = User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(15);
        return view('admin.users.index', compact('users'));
    }

    public function userCreate()
    {
        return view('admin.users.create');
    }

    public function userStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,family,caregiver',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => $request->password,
            'role' => $request->role,
            'is_active' => true,
        ]);

        return redirect()->route('admin.users')->with('success', 'User created successfully.');
    }

    public function userEdit($id)
    {
        $user = User::findOrFail($id);
        return view('admin.users.edit', compact('user'));
    }

    public function userUpdate(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $id,
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:8',
            'role' => 'required|in:admin,family,caregiver',
            'is_active' => 'nullable|boolean',
        ]);

        $data = $request->only(['name', 'email', 'phone', 'role']);
        $data['is_active'] = $request->has('is_active');

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        $user->update($data);

        return redirect()->route('admin.users')->with('success', 'User updated successfully.');
    }

    public function userDestroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'Cannot delete the last admin user.');
        }

        $user->delete();
        return redirect()->route('admin.users')->with('success', 'User deleted successfully.');
    }

    // ==========================================
    // TRANSACTION MANAGEMENT
    // ==========================================

    public function transactions(Request $request)
    {
        $query = Transaction::with(['user', 'elderly', 'subscription.package']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $transactions = $query->latest()->paginate(15);
        return view('admin.transactions.index', compact('transactions'));
    }

    public function transactionShow($id)
    {
        $transaction = Transaction::with(['user', 'elderly', 'subscription.package'])->findOrFail($id);
        return view('admin.transactions.show', compact('transaction'));
    }

    public function transactionUpdate(Request $request, $id)
    {
        $transaction = Transaction::findOrFail($id);

        $request->validate([
            'status' => 'required|in:pending,completed,cancelled,refunded',
        ]);

        $transaction->update([
            'status' => $request->status,
            'paid_at' => $request->status === 'completed' ? now() : $transaction->paid_at,
        ]);

        if ($request->status === 'completed' && $transaction->subscription_id) {
            $transaction->subscription->update(['status' => 'active']);
        }

        return back()->with('success', 'Transaction updated successfully.');
    }

    // ==========================================
    // PACKAGE MANAGEMENT
    // ==========================================

    public function packages()
    {
        $packages = SubscriptionPackage::withCount('subscriptions')->orderBy('sort_order')->get();
        return view('admin.packages.index', compact('packages'));
    }

    public function packageCreate()
    {
        return view('admin.packages.create');
    }

    public function packageStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_days' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'features' => 'nullable|string',
            'max_elderly' => 'nullable|integer|min:1',
        ]);

        $data = $request->except('features');
        if ($request->filled('features')) {
            $data['features'] = array_map('trim', explode("\n", $request->features));
        }
        $data['is_active'] = $request->has('is_active');

        SubscriptionPackage::create($data);

        return redirect()->route('admin.packages')->with('success', 'Package created successfully.');
    }

    public function packageEdit($id)
    {
        $package = SubscriptionPackage::findOrFail($id);
        return view('admin.packages.edit', compact('package'));
    }

    public function packageUpdate(Request $request, $id)
    {
        $package = SubscriptionPackage::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_days' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'features' => 'nullable|string',
            'max_elderly' => 'nullable|integer|min:1',
        ]);

        $data = $request->except('features');
        if ($request->filled('features')) {
            $data['features'] = array_map('trim', explode("\n", $request->features));
        }
        $data['is_active'] = $request->has('is_active');

        $package->update($data);

        return redirect()->route('admin.packages')->with('success', 'Package updated successfully.');
    }

    public function packageDestroy($id)
    {
        $package = SubscriptionPackage::findOrFail($id);

        if ($package->subscriptions()->where('status', 'active')->exists()) {
            return back()->with('error', 'Cannot delete package with active subscriptions.');
        }

        $package->delete();
        return redirect()->route('admin.packages')->with('success', 'Package deleted successfully.');
    }

    // ==========================================
    // REPORTS
    // ==========================================

    public function reports(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->subMonth()->format('Y-m-d'));
        $dateTo = $request->get('date_to', now()->format('Y-m-d'));

        // Revenue data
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

        // User stats
        $userStats = [
            'total' => User::count(),
            'admin' => User::where('role', 'admin')->count(),
            'family' => User::where('role', 'family')->count(),
            'caregiver' => User::where('role', 'caregiver')->count(),
            'active' => User::where('is_active', true)->count(),
            'new_this_month' => User::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
        ];

        // Subscription stats
        $subscriptionStats = [
            'total' => Subscription::count(),
            'active' => Subscription::where('status', 'active')->count(),
            'expired' => Subscription::where('status', 'expired')->count(),
            'pending' => Subscription::where('status', 'pending')->count(),
        ];

        $popularPackages = SubscriptionPackage::withCount('subscriptions')
            ->orderByDesc('subscriptions_count')
            ->get();

        return view('admin.reports.index', compact(
            'dateFrom', 'dateTo', 'dailyRevenue', 'totalRevenue',
            'userStats', 'subscriptionStats', 'popularPackages'
        ));
    }
}
