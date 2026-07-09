<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HealthData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HealthDataController extends Controller
{
    /**
     * Record health data
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'elderly_id' => 'required|exists:elderlies,id',
            'blood_pressure_systolic' => 'nullable|integer|min:60|max:250',
            'blood_pressure_diastolic' => 'nullable|integer|min:40|max:150',
            'heart_rate' => 'nullable|integer|min:30|max:220',
            'temperature' => 'nullable|numeric|min:34|max:42',
            'blood_sugar' => 'nullable|numeric|min:20|max:600',
            'weight' => 'nullable|numeric|min:20|max:300',
            'oxygen_saturation' => 'nullable|integer|min:50|max:100',
            'notes' => 'nullable|string',
            'recorded_at' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $healthData = HealthData::create([
                'elderly_id' => $request->elderly_id,
                'recorded_by' => $request->user()->id,
                'blood_pressure_systolic' => $request->blood_pressure_systolic,
                'blood_pressure_diastolic' => $request->blood_pressure_diastolic,
                'heart_rate' => $request->heart_rate,
                'temperature' => $request->temperature,
                'blood_sugar' => $request->blood_sugar,
                'weight' => $request->weight,
                'oxygen_saturation' => $request->oxygen_saturation,
                'notes' => $request->notes,
                'recorded_at' => $request->recorded_at ?? now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Health data recorded successfully',
                'data' => $healthData->load(['elderly', 'recorder']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to record health data',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Get health records for specific elderly
     */
    public function getByElderly(Request $request, $elderlyId)
    {
        try {
            $healthData = HealthData::where('elderly_id', $elderlyId)
                ->with(['recorder'])
                ->latest('recorded_at')
                ->paginate(20);

            return response()->json([
                'success' => true,
                'message' => 'Health records retrieved successfully',
                'data' => $healthData,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve health records',
                'data' => null,
            ], 500);
        }
    }
}
