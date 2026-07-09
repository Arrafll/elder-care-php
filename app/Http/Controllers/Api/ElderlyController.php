<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Elderly;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ElderlyController extends Controller
{
    /**
     * List all elderly for current user
     */
    public function index(Request $request)
    {
        try {
            $elderlies = $request->user()->elderlies()->with(['subscriptions', 'activities' => function ($q) {
                $q->latest()->limit(5);
            }])->get();

            return response()->json([
                'success' => true,
                'message' => 'Elderly list retrieved successfully',
                'data' => $elderlies,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve elderly list',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Store a new elderly
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female',
            'address' => 'nullable|string',
            'medical_conditions' => 'nullable|string',
            'allergies' => 'nullable|string',
            'blood_type' => 'nullable|string|max:5',
            'emergency_contact' => 'nullable|string|max:255',
            'emergency_phone' => 'nullable|string|max:20',
            'photo' => 'nullable|image|max:2048',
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
            $data = $request->except(['photo']);
            $data['user_id'] = $request->user()->id;

            if ($request->hasFile('photo')) {
                $path = $request->file('photo')->store('elderly_photos', 'public');
                $data['photo'] = $path;
            }

            $elderly = Elderly::create($data);

            return response()->json([
                'success' => true,
                'message' => 'Elderly added successfully',
                'data' => $elderly,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to add elderly',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Show elderly detail
     */
    public function show(Request $request, $id)
    {
        try {
            $elderly = Elderly::where('user_id', $request->user()->id)
                ->with(['activities' => function ($q) {
                    $q->latest()->limit(10);
                }, 'subscriptions.package', 'visits.caregiver', 'healthData' => function ($q) {
                    $q->latest()->limit(10);
                }])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Elderly details retrieved successfully',
                'data' => $elderly,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Elderly not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve elderly details',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Update elderly
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female',
            'address' => 'nullable|string',
            'medical_conditions' => 'nullable|string',
            'allergies' => 'nullable|string',
            'blood_type' => 'nullable|string|max:5',
            'emergency_contact' => 'nullable|string|max:255',
            'emergency_phone' => 'nullable|string|max:20',
            'photo' => 'nullable|image|max:2048',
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
            $elderly = Elderly::where('user_id', $request->user()->id)->findOrFail($id);

            $data = $request->except(['photo']);

            if ($request->hasFile('photo')) {
                $path = $request->file('photo')->store('elderly_photos', 'public');
                $data['photo'] = $path;
            }

            $elderly->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Elderly updated successfully',
                'data' => $elderly->fresh(),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Elderly not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update elderly',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Delete elderly
     */
    public function destroy(Request $request, $id)
    {
        try {
            $elderly = Elderly::where('user_id', $request->user()->id)->findOrFail($id);
            $elderly->delete();

            return response()->json([
                'success' => true,
                'message' => 'Elderly deleted successfully',
                'data' => null,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Elderly not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete elderly',
                'data' => null,
            ], 500);
        }
    }
}
