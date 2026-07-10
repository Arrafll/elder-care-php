@extends('admin.layouts.app')

@section('title', 'Edit Task')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('admin.tasks') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Back to Tasks
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-6 border-b border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800">Edit Task #{{ $task->id }}</h3>
            <p class="text-sm text-gray-500 mt-1">Update task details and assignment.</p>
        </div>

        <form method="POST" action="{{ route('admin.tasks.update', $task->id) }}" class="p-6 space-y-6">
            @csrf
            @method('PUT')

            <!-- Assignment -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="caregiver_id" class="block text-sm font-medium text-gray-700 mb-1">Caregiver <span class="text-red-500">*</span></label>
                    <select name="caregiver_id" id="caregiver_id" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 @error('caregiver_id') border-red-500 @enderror">
                        <option value="">Select Caregiver</option>
                        @foreach($caregivers as $caregiver)
                            <option value="{{ $caregiver->id }}" {{ old('caregiver_id', $task->caregiver_id) == $caregiver->id ? 'selected' : '' }}>
                                {{ $caregiver->name }} ({{ $caregiver->email }})
                            </option>
                        @endforeach
                    </select>
                    @error('caregiver_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="elderly_id" class="block text-sm font-medium text-gray-700 mb-1">Elderly Person <span class="text-red-500">*</span></label>
                    <select name="elderly_id" id="elderly_id" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 @error('elderly_id') border-red-500 @enderror">
                        <option value="">Select Elderly</option>
                        @foreach($elderly as $elder)
                            <option value="{{ $elder->id }}" {{ old('elderly_id', $task->elderly_id) == $elder->id ? 'selected' : '' }}>
                                {{ $elder->name }} {{ $elder->age ? '(Age: ' . $elder->age . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('elderly_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Task Details -->
            <div>
                <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Task Title <span class="text-red-500">*</span></label>
                <input type="text" name="title" id="title" value="{{ old('title', $task->title) }}" required
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 @error('title') border-red-500 @enderror">
                @error('title')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" id="description" rows="3"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 @error('description') border-red-500 @enderror">{{ old('description', $task->description) }}</textarea>
                @error('description')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Type, Priority & Status -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label for="task_type" class="block text-sm font-medium text-gray-700 mb-1">Task Type <span class="text-red-500">*</span></label>
                    <select name="task_type" id="task_type" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 @error('task_type') border-red-500 @enderror">
                        <option value="daily_care" {{ old('task_type', $task->task_type) === 'daily_care' ? 'selected' : '' }}>Daily Care</option>
                        <option value="medical" {{ old('task_type', $task->task_type) === 'medical' ? 'selected' : '' }}>Medical</option>
                        <option value="exercise" {{ old('task_type', $task->task_type) === 'exercise' ? 'selected' : '' }}>Exercise</option>
                        <option value="meal" {{ old('task_type', $task->task_type) === 'meal' ? 'selected' : '' }}>Meal</option>
                        <option value="hygiene" {{ old('task_type', $task->task_type) === 'hygiene' ? 'selected' : '' }}>Hygiene</option>
                        <option value="companionship" {{ old('task_type', $task->task_type) === 'companionship' ? 'selected' : '' }}>Companionship</option>
                        <option value="other" {{ old('task_type', $task->task_type) === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                    @error('task_type')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="priority" class="block text-sm font-medium text-gray-700 mb-1">Priority <span class="text-red-500">*</span></label>
                    <select name="priority" id="priority" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 @error('priority') border-red-500 @enderror">
                        <option value="low" {{ old('priority', $task->priority) === 'low' ? 'selected' : '' }}>Low</option>
                        <option value="medium" {{ old('priority', $task->priority) === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="high" {{ old('priority', $task->priority) === 'high' ? 'selected' : '' }}>High</option>
                        <option value="urgent" {{ old('priority', $task->priority) === 'urgent' ? 'selected' : '' }}>Urgent</option>
                    </select>
                    @error('priority')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status <span class="text-red-500">*</span></label>
                    <select name="status" id="status" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 @error('status') border-red-500 @enderror">
                        <option value="pending" {{ old('status', $task->status) === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="in_progress" {{ old('status', $task->status) === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="completed" {{ old('status', $task->status) === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="cancelled" {{ old('status', $task->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                    @error('status')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Schedule -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label for="scheduled_date" class="block text-sm font-medium text-gray-700 mb-1">Scheduled Date <span class="text-red-500">*</span></label>
                    <input type="date" name="scheduled_date" id="scheduled_date" value="{{ old('scheduled_date', $task->scheduled_date->format('Y-m-d')) }}" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 @error('scheduled_date') border-red-500 @enderror">
                    @error('scheduled_date')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="scheduled_time" class="block text-sm font-medium text-gray-700 mb-1">Scheduled Time</label>
                    <input type="time" name="scheduled_time" id="scheduled_time" value="{{ old('scheduled_time', $task->scheduled_time) }}"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 @error('scheduled_time') border-red-500 @enderror">
                    @error('scheduled_time')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="due_date" class="block text-sm font-medium text-gray-700 mb-1">Due Date</label>
                    <input type="date" name="due_date" id="due_date" value="{{ old('due_date', $task->due_date ? $task->due_date->format('Y-m-d') : '') }}"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 @error('due_date') border-red-500 @enderror">
                    @error('due_date')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Notes -->
            <div>
                <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Admin Notes</label>
                <textarea name="notes" id="notes" rows="2"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500 @error('notes') border-red-500 @enderror">{{ old('notes', $task->notes) }}</textarea>
                @error('notes')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            @if($task->caregiver_notes)
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Caregiver Notes</label>
                <div class="bg-blue-50 rounded-lg p-3">
                    <p class="text-sm text-gray-600">{{ $task->caregiver_notes }}</p>
                </div>
            </div>
            @endif

            <!-- Recurring -->
            <div class="bg-gray-50 rounded-lg p-4">
                <div class="flex items-center gap-3">
                    <input type="checkbox" name="is_recurring" id="is_recurring" value="1" {{ old('is_recurring', $task->is_recurring) ? 'checked' : '' }}
                        class="rounded border-gray-300 text-primary-500 focus:ring-primary-500"
                        onchange="document.getElementById('recurrence_section').classList.toggle('hidden')">
                    <label for="is_recurring" class="text-sm font-medium text-gray-700">This is a recurring task</label>
                </div>

                <div id="recurrence_section" class="{{ old('is_recurring', $task->is_recurring) ? '' : 'hidden' }} mt-3">
                    <label for="recurrence_pattern" class="block text-sm font-medium text-gray-700 mb-1">Recurrence Pattern</label>
                    <select name="recurrence_pattern" id="recurrence_pattern"
                        class="w-full md:w-1/3 px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500">
                        <option value="daily" {{ old('recurrence_pattern', $task->recurrence_pattern) === 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="weekly" {{ old('recurrence_pattern', $task->recurrence_pattern) === 'weekly' ? 'selected' : '' }}>Weekly</option>
                        <option value="monthly" {{ old('recurrence_pattern', $task->recurrence_pattern) === 'monthly' ? 'selected' : '' }}>Monthly</option>
                    </select>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                <a href="{{ route('admin.tasks') }}" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-lg text-sm hover:bg-gray-200">Cancel</a>
                <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg text-sm hover:bg-primary-600">Update Task</button>
            </div>
        </form>
    </div>
</div>
@endsection
