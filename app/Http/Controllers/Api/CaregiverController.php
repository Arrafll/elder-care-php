<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CaregiverTask;
use App\Models\Elderly;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CaregiverController extends Controller
{
    /**
     * Get caregiver dashboard summary
     */
    public function dashboard()
    {
        try {
            $user = auth()->user();

            $stats = [
                'total_tasks' => CaregiverTask::forCaregiver($user->id)->count(),
                'pending_tasks' => CaregiverTask::forCaregiver($user->id)->pending()->count(),
                'in_progress_tasks' => CaregiverTask::forCaregiver($user->id)->inProgress()->count(),
                'completed_tasks' => CaregiverTask::forCaregiver($user->id)->completed()->count(),
                'today_tasks' => CaregiverTask::forCaregiver($user->id)->today()->count(),
                'assigned_elderly_count' => CaregiverTask::forCaregiver($user->id)
                    ->distinct('elderly_id')
                    ->count('elderly_id'),
            ];

            $todayTasks = CaregiverTask::with(['elderly', 'assignedBy'])
                ->forCaregiver($user->id)
                ->today()
                ->orderBy('scheduled_time')
                ->get();

            $upcomingTasks = CaregiverTask::with(['elderly', 'assignedBy'])
                ->forCaregiver($user->id)
                ->upcoming()
                ->orderBy('scheduled_date')
                ->orderBy('scheduled_time')
                ->limit(10)
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Caregiver dashboard retrieved successfully',
                'data' => [
                    'stats' => $stats,
                    'today_tasks' => $todayTasks,
                    'upcoming_tasks' => $upcomingTasks,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve caregiver dashboard',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Get all tasks assigned to the caregiver
     */
    public function tasks(Request $request)
    {
        try {
            $user = auth()->user();
            $query = CaregiverTask::with(['elderly', 'assignedBy'])
                ->forCaregiver($user->id);

            // Filters
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }
            if ($request->has('task_type')) {
                $query->where('task_type', $request->task_type);
            }
            if ($request->has('priority')) {
                $query->where('priority', $request->priority);
            }
            if ($request->has('elderly_id')) {
                $query->where('elderly_id', $request->elderly_id);
            }
            if ($request->has('date')) {
                $query->whereDate('scheduled_date', $request->date);
            }
            if ($request->has('date_from')) {
                $query->whereDate('scheduled_date', '>=', $request->date_from);
            }
            if ($request->has('date_to')) {
                $query->whereDate('scheduled_date', '<=', $request->date_to);
            }

            $tasks = $query->orderBy('scheduled_date')
                ->orderBy('scheduled_time')
                ->paginate($request->get('per_page', 15));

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
     * Get a specific task detail
     */
    public function taskShow($id)
    {
        try {
            $user = auth()->user();
            $task = CaregiverTask::with(['elderly', 'assignedBy'])
                ->forCaregiver($user->id)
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
     * Update task status (caregiver can start, complete, or add notes)
     */
    public function taskUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|in:in_progress,completed',
            'caregiver_notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $user = auth()->user();
            $task = CaregiverTask::forCaregiver($user->id)->findOrFail($id);

            $data = [];

            if ($request->has('status')) {
                $data['status'] = $request->status;

                if ($request->status === 'in_progress' && !$task->started_at) {
                    $data['started_at'] = now();
                }
                if ($request->status === 'completed') {
                    $data['completed_at'] = now();
                }
            }

            if ($request->has('caregiver_notes')) {
                $data['caregiver_notes'] = $request->caregiver_notes;
            }

            $task->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Task updated successfully',
                'data' => $task->fresh()->load(['elderly', 'assignedBy']),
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
     * Get assigned elderly list for caregiver
     */
    public function assignedElderly()
    {
        try {
            $user = auth()->user();

            // Get unique elderly IDs from assigned tasks
            $elderlyIds = CaregiverTask::forCaregiver($user->id)
                ->whereIn('status', ['pending', 'in_progress', 'completed'])
                ->distinct()
                ->pluck('elderly_id');

            $elderly = Elderly::whereIn('id', $elderlyIds)
                ->withCount(['caregiverTasks as active_tasks_count' => function ($query) use ($user) {
                    $query->where('caregiver_id', $user->id)
                        ->whereIn('status', ['pending', 'in_progress']);
                }])
                ->get()
                ->map(function ($elder) {
                    return [
                        'id' => $elder->id,
                        'name' => $elder->name,
                        'age' => $elder->age,
                        'gender' => $elder->gender,
                        'medical_conditions' => $elder->medical_conditions,
                        'allergies' => $elder->allergies,
                        'blood_type' => $elder->blood_type,
                        'photo' => $elder->photo,
                        'active_tasks_count' => $elder->active_tasks_count,
                    ];
                });

            return response()->json([
                'success' => true,
                'message' => 'Assigned elderly retrieved successfully',
                'data' => $elderly,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve assigned elderly',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Get tasks for a specific elderly person
     */
    public function elderlyTasks(Request $request, $elderlyId)
    {
        try {
            $user = auth()->user();

            // Verify elderly is assigned to this caregiver
            $hasAssignment = CaregiverTask::forCaregiver($user->id)
                ->forElderly($elderlyId)
                ->exists();

            if (!$hasAssignment) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not assigned to this elderly person',
                    'data' => null,
                ], 403);
            }

            $query = CaregiverTask::with(['assignedBy'])
                ->forCaregiver($user->id)
                ->forElderly($elderlyId);

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            $tasks = $query->orderBy('scheduled_date', 'desc')
                ->orderBy('scheduled_time')
                ->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'message' => 'Elderly tasks retrieved successfully',
                'data' => $tasks,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve elderly tasks',
                'data' => null,
            ], 500);
        }
    }
}
