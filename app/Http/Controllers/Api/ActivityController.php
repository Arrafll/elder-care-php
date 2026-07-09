<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ActivityController extends Controller
{
    /**
     * Log a new activity
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'elderly_id' => 'required|exists:elderlies,id',
            'activity_type' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration' => 'nullable|integer|min:1',
            'mood_level' => 'nullable|in:very_sad,sad,neutral,happy,very_happy',
            'activity_date' => 'required|date',
            'activity_time' => 'nullable|date_format:H:i',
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
            $activity = Activity::create([
                'elderly_id' => $request->elderly_id,
                'user_id' => $request->user()->id,
                'activity_type' => $request->activity_type,
                'description' => $request->description,
                'duration' => $request->duration,
                'mood_level' => $request->mood_level,
                'activity_date' => $request->activity_date,
                'activity_time' => $request->activity_time,
                'notes' => $request->notes,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Activity logged successfully',
                'data' => $activity->load(['elderly', 'user']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to log activity',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Get activities for specific elderly
     */
    public function getByElderly(Request $request, $elderlyId)
    {
        try {
            $activities = Activity::where('elderly_id', $elderlyId)
                ->with(['user'])
                ->latest('activity_date')
                ->paginate(20);

            return response()->json([
                'success' => true,
                'message' => 'Activities retrieved successfully',
                'data' => $activities,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve activities',
                'data' => null,
            ], 500);
        }
    }
}
