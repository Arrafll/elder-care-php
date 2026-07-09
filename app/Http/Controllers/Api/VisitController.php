<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class VisitController extends Controller
{
    /**
     * Schedule a new visit
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'elderly_id' => 'required|exists:elderlies,id',
            'caregiver_id' => 'required|exists:users,id',
            'scheduled_date' => 'required|date|after_or_equal:today',
            'scheduled_time' => 'required|date_format:H:i',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $visit = Visit::create([
                'elderly_id' => $request->elderly_id,
                'caregiver_id' => $request->caregiver_id,
                'scheduled_date' => $request->scheduled_date,
                'scheduled_time' => $request->scheduled_time,
                'status' => 'scheduled',
                'notes' => $request->notes,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Visit scheduled successfully',
                'data' => $visit->load(['elderly', 'caregiver']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to schedule visit',
                'data' => null,
            ], 500);
        }
    }

    /**
     * List visits
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $query = Visit::with(['elderly', 'caregiver']);

            if ($user->isCaregiver()) {
                $query->where('caregiver_id', $user->id);
            } elseif ($user->isFamily()) {
                $query->whereHas('elderly', function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                });
            }

            $visits = $query->latest('scheduled_date')->paginate(20);

            return response()->json([
                'success' => true,
                'message' => 'Visits retrieved successfully',
                'data' => $visits,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve visits',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Show visit detail
     */
    public function show(Request $request, $id)
    {
        try {
            $visit = Visit::with(['elderly', 'caregiver'])->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Visit details retrieved successfully',
                'data' => $visit,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Visit not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve visit details',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Update visit status
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|in:scheduled,in_progress,completed,cancelled,missed',
            'actual_start_time' => 'nullable|date',
            'actual_end_time' => 'nullable|date',
            'notes' => 'nullable|string',
            'report' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $visit = Visit::findOrFail($id);
            $visit->update($request->only([
                'status', 'actual_start_time', 'actual_end_time', 'notes', 'report',
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Visit updated successfully',
                'data' => $visit->fresh()->load(['elderly', 'caregiver']),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Visit not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update visit',
                'data' => null,
            ], 500);
        }
    }
}
