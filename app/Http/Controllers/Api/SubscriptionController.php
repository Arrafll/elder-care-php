<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SubscriptionController extends Controller
{
    /**
     * Get available packages
     */
    public function packages()
    {
        try {
            $packages = SubscriptionPackage::where('is_active', true)
                ->orderBy('sort_order')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Packages retrieved successfully',
                'data' => $packages,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve packages',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Create a new subscription
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'elderly_id' => 'required|exists:elderlies,id',
            'package_id' => 'required|exists:subscription_packages,id',
            'payment_method' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'data' => $validator->errors(),
            ], 422);
        }

        try {
            $package = SubscriptionPackage::findOrFail($request->package_id);

            $subscription = Subscription::create([
                'user_id' => $request->user()->id,
                'elderly_id' => $request->elderly_id,
                'package_id' => $package->id,
                'start_date' => now(),
                'end_date' => now()->addDays($package->duration_days),
                'price' => $package->price,
                'status' => 'pending',
            ]);

            // Create transaction
            $transaction = Transaction::create([
                'user_id' => $request->user()->id,
                'elderly_id' => $request->elderly_id,
                'subscription_id' => $subscription->id,
                'type' => 'subscription',
                'amount' => $package->price,
                'payment_method' => $request->payment_method ?? 'pending',
                'status' => 'pending',
                'description' => "Subscription: {$package->name}",
                'transaction_code' => 'TRX-' . strtoupper(Str::random(10)),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Subscription created successfully',
                'data' => [
                    'subscription' => $subscription->load('package'),
                    'transaction' => $transaction,
                ],
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create subscription',
                'data' => null,
            ], 500);
        }
    }

    /**
     * List user subscriptions
     */
    public function index(Request $request)
    {
        try {
            $subscriptions = Subscription::where('user_id', $request->user()->id)
                ->with(['package', 'elderly'])
                ->latest()
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Subscriptions retrieved successfully',
                'data' => $subscriptions,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve subscriptions',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Show subscription detail
     */
    public function show(Request $request, $id)
    {
        try {
            $subscription = Subscription::where('user_id', $request->user()->id)
                ->with(['package', 'elderly', 'transaction'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Subscription details retrieved successfully',
                'data' => $subscription,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve subscription details',
                'data' => null,
            ], 500);
        }
    }
}
