@extends('admin.layouts.app')

@section('title', 'Task Details')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
        <a href="{{ route('admin.tasks') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Back to Tasks
        </a>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.tasks.edit', $task->id) }}" class="inline-flex items-center px-4 py-2 bg-yellow-500 text-white rounded-lg text-sm hover:bg-yellow-600 gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                Edit
            </a>
            <form method="POST" action="{{ route('admin.tasks.destroy', $task->id) }}" class="inline" onsubmit="return confirm('Are you sure you want to delete this task?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600 gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    Delete
                </button>
            </form>
        </div>
    </div>

    <!-- Task Header -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
        <div class="p-6">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <h3 class="text-xl font-semibold text-gray-800">{{ $task->title }}</h3>
                    <p class="text-sm text-gray-400 mt-1">Task #{{ $task->id }} · Created {{ $task->created_at->format('d M Y, H:i') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 text-xs font-medium rounded-full
                        {{ $task->priority === 'low' ? 'bg-gray-100 text-gray-700' : '' }}
                        {{ $task->priority === 'medium' ? 'bg-blue-100 text-blue-700' : '' }}
                        {{ $task->priority === 'high' ? 'bg-orange-100 text-orange-700' : '' }}
                        {{ $task->priority === 'urgent' ? 'bg-red-100 text-red-700' : '' }}">
                        {{ ucfirst($task->priority) }} Priority
                    </span>
                    <span class="px-3 py-1 text-xs font-medium rounded-full
                        {{ $task->status === 'pending' ? 'bg-yellow-100 text-yellow-700' : '' }}
                        {{ $task->status === 'in_progress' ? 'bg-blue-100 text-blue-700' : '' }}
                        {{ $task->status === 'completed' ? 'bg-green-100 text-green-700' : '' }}
                        {{ $task->status === 'cancelled' ? 'bg-red-100 text-red-700' : '' }}">
                        {{ str_replace('_', ' ', ucfirst($task->status)) }}
                    </span>
                </div>
            </div>

            @if($task->description)
                <div class="bg-gray-50 rounded-lg p-4 mb-4">
                    <p class="text-sm text-gray-600">{{ $task->description }}</p>
                </div>
            @endif

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <p class="text-xs text-gray-400 uppercase">Task Type</p>
                    <p class="text-sm font-medium text-gray-800 mt-1">
                        <span class="px-2 py-1 bg-gray-100 rounded-full text-xs">{{ $task->task_type_label }}</span>
                    </p>
                </div>
                <div>
                    <p class="text-xs text-gray-400 uppercase">Scheduled Date</p>
                    <p class="text-sm font-medium text-gray-800 mt-1">{{ $task->scheduled_date->format('d M Y') }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-400 uppercase">Scheduled Time</p>
                    <p class="text-sm font-medium text-gray-800 mt-1">{{ $task->scheduled_time ?? 'Not set' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-400 uppercase">Due Date</p>
                    <p class="text-sm font-medium text-gray-800 mt-1">{{ $task->due_date ? $task->due_date->format('d M Y') : 'Not set' }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- People Involved -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <!-- Caregiver -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-xs text-gray-400 uppercase mb-3">Assigned Caregiver</p>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center text-green-600 font-medium text-sm">
                    {{ strtoupper(substr($task->caregiver->name ?? 'N', 0, 2)) }}
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-800">{{ $task->caregiver->name ?? 'N/A' }}</p>
                    <p class="text-xs text-gray-400">{{ $task->caregiver->email ?? '' }}</p>
                </div>
            </div>
        </div>

        <!-- Elderly -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-xs text-gray-400 uppercase mb-3">Elderly Person</p>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center text-purple-600 font-medium text-sm">
                    {{ strtoupper(substr($task->elderly->name ?? 'N', 0, 2)) }}
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-800">{{ $task->elderly->name ?? 'N/A' }}</p>
                    <p class="text-xs text-gray-400">{{ $task->elderly->age ? 'Age: ' . $task->elderly->age : '' }}</p>
                </div>
            </div>
        </div>

        <!-- Assigned By -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-xs text-gray-400 uppercase mb-3">Assigned By</p>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center text-red-600 font-medium text-sm">
                    {{ strtoupper(substr($task->assignedBy->name ?? 'N', 0, 2)) }}
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-800">{{ $task->assignedBy->name ?? 'N/A' }}</p>
                    <p class="text-xs text-gray-400">Admin</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Timeline & Notes -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <!-- Timeline -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-xs text-gray-400 uppercase mb-4">Timeline</p>
            <div class="space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-2 h-2 bg-green-500 rounded-full mt-1.5 flex-shrink-0"></div>
                    <div>
                        <p class="text-sm text-gray-800">Created</p>
                        <p class="text-xs text-gray-400">{{ $task->created_at->format('d M Y, H:i') }}</p>
                    </div>
                </div>
                @if($task->started_at)
                <div class="flex items-start gap-3">
                    <div class="w-2 h-2 bg-blue-500 rounded-full mt-1.5 flex-shrink-0"></div>
                    <div>
                        <p class="text-sm text-gray-800">Started</p>
                        <p class="text-xs text-gray-400">{{ $task->started_at->format('d M Y, H:i') }}</p>
                    </div>
                </div>
                @endif
                @if($task->completed_at)
                <div class="flex items-start gap-3">
                    <div class="w-2 h-2 bg-green-500 rounded-full mt-1.5 flex-shrink-0"></div>
                    <div>
                        <p class="text-sm text-gray-800">Completed</p>
                        <p class="text-xs text-gray-400">{{ $task->completed_at->format('d M Y, H:i') }}</p>
                    </div>
                </div>
                @endif
                @if($task->is_recurring)
                <div class="flex items-start gap-3">
                    <div class="w-2 h-2 bg-purple-500 rounded-full mt-1.5 flex-shrink-0"></div>
                    <div>
                        <p class="text-sm text-gray-800">Recurring Task</p>
                        <p class="text-xs text-gray-400">{{ ucfirst($task->recurrence_pattern ?? 'N/A') }}</p>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Notes -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <p class="text-xs text-gray-400 uppercase mb-4">Notes</p>
            <div class="space-y-4">
                @if($task->notes)
                <div>
                    <p class="text-xs font-medium text-gray-500 mb-1">Admin Notes</p>
                    <div class="bg-gray-50 rounded-lg p-3">
                        <p class="text-sm text-gray-600">{{ $task->notes }}</p>
                    </div>
                </div>
                @endif
                @if($task->caregiver_notes)
                <div>
                    <p class="text-xs font-medium text-gray-500 mb-1">Caregiver Notes</p>
                    <div class="bg-blue-50 rounded-lg p-3">
                        <p class="text-sm text-gray-600">{{ $task->caregiver_notes }}</p>
                    </div>
                </div>
                @endif
                @if(!$task->notes && !$task->caregiver_notes)
                <p class="text-sm text-gray-400 text-center py-4">No notes yet</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
