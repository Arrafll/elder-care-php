@extends('admin.layouts.app')

@section('title', 'Transaction Detail')

@section('content')
<div class="max-w-2xl">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Transaction Information</h3>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <p class="text-sm text-gray-500">Transaction Code</p>
                <p class="text-sm font-mono font-medium text-gray-800">{{ $transaction->transaction_code ?? '-' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Status</p>
                <span class="px-2 py-1 text-xs font-medium rounded-full
                    {{ $transaction->status === 'completed' ? 'bg-green-100 text-green-700' : '' }}
                    {{ $transaction->status === 'pending' ? 'bg-yellow-100 text-yellow-700' : '' }}
                    {{ $transaction->status === 'cancelled' ? 'bg-red-100 text-red-700' : '' }}
                    {{ $transaction->status === 'refunded' ? 'bg-gray-100 text-gray-700' : '' }}">
                    {{ ucfirst($transaction->status) }}
                </span>
            </div>
            <div>
                <p class="text-sm text-gray-500">User</p>
                <p class="text-sm font-medium text-gray-800">{{ $transaction->user->name ?? 'N/A' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Amount</p>
                <p class="text-sm font-bold text-gray-800">Rp {{ number_format($transaction->amount) }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Type</p>
                <p class="text-sm text-gray-800">{{ ucfirst($transaction->type) }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Payment Method</p>
                <p class="text-sm text-gray-800">{{ $transaction->payment_method ?? '-' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Created</p>
                <p class="text-sm text-gray-800">{{ $transaction->created_at->format('d M Y H:i') }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Paid At</p>
                <p class="text-sm text-gray-800">{{ $transaction->paid_at ? $transaction->paid_at->format('d M Y H:i') : '-' }}</p>
            </div>
        </div>

        @if($transaction->description)
        <div class="mt-4">
            <p class="text-sm text-gray-500">Description</p>
            <p class="text-sm text-gray-800">{{ $transaction->description }}</p>
        </div>
        @endif
    </div>

    <!-- Update Status -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Update Status</h3>
        <form method="POST" action="{{ route('admin.transactions.update', $transaction->id) }}">
            @csrf @method('PUT')
            <div class="flex gap-3">
                <select name="status" class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 outline-none text-sm">
                    <option value="pending" {{ $transaction->status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="completed" {{ $transaction->status === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ $transaction->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    <option value="refunded" {{ $transaction->status === 'refunded' ? 'selected' : '' }}>Refunded</option>
                </select>
                <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 text-sm font-medium">Update</button>
            </div>
        </form>
    </div>

    <div class="mt-4">
        <a href="{{ route('admin.transactions') }}" class="text-sm text-primary-500 hover:text-primary-600">← Back to Transactions</a>
    </div>
</div>
@endsection
