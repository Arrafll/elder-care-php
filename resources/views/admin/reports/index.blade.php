@extends('admin.layouts.app')

@section('title', 'Reports')

@section('content')
<!-- Date Filter -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
    <form method="GET" action="{{ route('admin.reports') }}" class="flex items-end gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">From</label>
            <input type="date" name="date_from" value="{{ $dateFrom }}"
                   class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 outline-none text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">To</label>
            <input type="date" name="date_to" value="{{ $dateTo }}"
                   class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 outline-none text-sm">
        </div>
        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 text-sm font-medium">Apply</button>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Revenue Report -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Revenue Report</h3>
        <div class="mb-4">
            <p class="text-3xl font-bold text-primary-500">Rp {{ number_format($totalRevenue) }}</p>
            <p class="text-sm text-gray-500">Total revenue ({{ $dateFrom }} to {{ $dateTo }})</p>
        </div>

        @if($dailyRevenue->count() > 0)
        <div class="space-y-2 max-h-64 overflow-y-auto">
            @foreach($dailyRevenue as $day)
            <div class="flex items-center justify-between py-2 border-b border-gray-50">
                <span class="text-sm text-gray-600">{{ \Carbon\Carbon::parse($day->date)->format('d M Y') }}</span>
                <div class="text-right">
                    <span class="text-sm font-medium text-gray-800">Rp {{ number_format($day->total) }}</span>
                    <span class="text-xs text-gray-400 ml-2">({{ $day->count }} txn)</span>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <p class="text-sm text-gray-400">No revenue data for this period</p>
        @endif
    </div>

    <!-- User Stats -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">User Statistics</h3>

        <div class="grid grid-cols-2 gap-4">
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-2xl font-bold text-gray-800">{{ $userStats['total'] }}</p>
                <p class="text-sm text-gray-500">Total Users</p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-2xl font-bold text-green-600">{{ $userStats['active'] }}</p>
                <p class="text-sm text-gray-500">Active Users</p>
            </div>
            <div class="bg-blue-50 rounded-lg p-4">
                <p class="text-2xl font-bold text-blue-600">{{ $userStats['customer'] }}</p>
                <p class="text-sm text-gray-500">Customers</p>
            </div>
            <div class="bg-green-50 rounded-lg p-4">
                <p class="text-2xl font-bold text-green-600">{{ $userStats['caregiver'] }}</p>
                <p class="text-sm text-gray-500">Caregivers</p>
            </div>
        </div>

        <div class="mt-4 pt-4 border-t border-gray-100">
            <div class="flex justify-between text-sm">
                <span class="text-gray-500">New this month</span>
                <span class="font-medium text-gray-800">{{ $userStats['new_this_month'] }}</span>
            </div>
            <div class="flex justify-between text-sm mt-2">
                <span class="text-gray-500">Admins</span>
                <span class="font-medium text-gray-800">{{ $userStats['admin'] }}</span>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Subscription Stats -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Subscription Statistics</h3>

        <div class="grid grid-cols-2 gap-4 mb-4">
            <div class="bg-green-50 rounded-lg p-4">
                <p class="text-2xl font-bold text-green-600">{{ $subscriptionStats['active'] }}</p>
                <p class="text-sm text-gray-500">Active</p>
            </div>
            <div class="bg-yellow-50 rounded-lg p-4">
                <p class="text-2xl font-bold text-yellow-600">{{ $subscriptionStats['pending'] }}</p>
                <p class="text-sm text-gray-500">Pending</p>
            </div>
            <div class="bg-red-50 rounded-lg p-4">
                <p class="text-2xl font-bold text-red-600">{{ $subscriptionStats['expired'] }}</p>
                <p class="text-sm text-gray-500">Expired</p>
            </div>
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-2xl font-bold text-gray-600">{{ $subscriptionStats['total'] }}</p>
                <p class="text-sm text-gray-500">Total</p>
            </div>
        </div>
    </div>

    <!-- Popular Packages -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Popular Packages</h3>

        <div class="space-y-3">
            @forelse($popularPackages as $package)
            <div class="flex items-center justify-between py-2 border-b border-gray-50">
                <div>
                    <p class="text-sm font-medium text-gray-800">{{ $package->name }}</p>
                    <p class="text-xs text-gray-400">Rp {{ number_format($package->price) }} / {{ $package->duration_days }} days</p>
                </div>
                <span class="px-3 py-1 bg-primary-100 text-primary-700 rounded-full text-xs font-medium">
                    {{ $package->subscriptions_count }} subs
                </span>
            </div>
            @empty
            <p class="text-sm text-gray-400">No packages yet</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
