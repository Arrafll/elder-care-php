@extends('admin.layouts.app')

@section('title', 'Transaction Management')

@section('content')
<div class="mb-6">
    <form method="GET" action="{{ route('admin.transactions') }}" class="flex gap-3">
        <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 outline-none text-sm">
            <option value="">All Status</option>
            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
            <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            <option value="refunded" {{ request('status') === 'refunded' ? 'selected' : '' }}>Refunded</option>
        </select>
        <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 text-sm">Filter</button>
    </form>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="w-full">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($transactions as $transaction)
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 text-sm font-mono text-gray-600">{{ $transaction->transaction_code ?? '-' }}</td>
                <td class="px-6 py-4 text-sm text-gray-800">{{ $transaction->user->name ?? 'N/A' }}</td>
                <td class="px-6 py-4 text-sm text-gray-600">{{ ucfirst($transaction->type) }}</td>
                <td class="px-6 py-4 text-sm font-medium text-gray-800">Rp {{ number_format($transaction->amount) }}</td>
                <td class="px-6 py-4">
                    <span class="px-2 py-1 text-xs font-medium rounded-full
                        {{ $transaction->status === 'completed' ? 'bg-green-100 text-green-700' : '' }}
                        {{ $transaction->status === 'pending' ? 'bg-yellow-100 text-yellow-700' : '' }}
                        {{ $transaction->status === 'cancelled' ? 'bg-red-100 text-red-700' : '' }}
                        {{ $transaction->status === 'refunded' ? 'bg-gray-100 text-gray-700' : '' }}">
                        {{ ucfirst($transaction->status) }}
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ $transaction->created_at->format('d M Y') }}</td>
                <td class="px-6 py-4 text-right">
                    <a href="{{ route('admin.transactions.show', $transaction->id) }}" class="text-primary-500 hover:text-primary-700 text-sm">View</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-6 py-8 text-center text-gray-400">No transactions found</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $transactions->withQueryString()->links() }}
</div>
@endsection
