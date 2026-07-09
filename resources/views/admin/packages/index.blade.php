@extends('admin.layouts.app')

@section('title', 'Package Management')

@section('content')
<div class="flex items-center justify-between mb-6">
    <p class="text-sm text-gray-500">Manage subscription packages</p>
    <a href="{{ route('admin.packages.create') }}" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 text-sm font-medium flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Add Package
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    @forelse($packages as $package)
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-lg font-semibold text-gray-800">{{ $package->name }}</h3>
                <span class="px-2 py-1 text-xs font-medium rounded-full {{ $package->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                    {{ $package->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
            <p class="text-2xl font-bold text-primary-500 mb-2">Rp {{ number_format($package->price) }}</p>
            <p class="text-sm text-gray-500 mb-3">{{ $package->duration_days }} days • Max {{ $package->max_elderly }} elderly</p>

            @if($package->description)
            <p class="text-sm text-gray-600 mb-3">{{ $package->description }}</p>
            @endif

            @if($package->features)
            <ul class="text-sm text-gray-600 space-y-1 mb-4">
                @foreach($package->features as $feature)
                <li class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    {{ $feature }}
                </li>
                @endforeach
            </ul>
            @endif

            <p class="text-xs text-gray-400">{{ $package->subscriptions_count }} subscriptions</p>
        </div>
        <div class="border-t border-gray-100 px-6 py-3 bg-gray-50 flex justify-between">
            <a href="{{ route('admin.packages.edit', $package->id) }}" class="text-sm text-primary-500 hover:text-primary-700">Edit</a>
            <form method="POST" action="{{ route('admin.packages.destroy', $package->id) }}" onsubmit="return confirm('Are you sure?')">
                @csrf @method('DELETE')
                <button type="submit" class="text-sm text-red-500 hover:text-red-700">Delete</button>
            </form>
        </div>
    </div>
    @empty
    <div class="col-span-3 text-center py-12 text-gray-400">No packages yet. Create your first package!</div>
    @endforelse
</div>
@endsection
