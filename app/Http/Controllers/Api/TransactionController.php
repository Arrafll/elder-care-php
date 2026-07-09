<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    /**
     * List user transactions
     */
    public function index(Request $request)
    {
        try {
            $transactions = Transaction::where('user_id', $request->user()->id)
                ->with(['elderly', 'subscription.package'])
                ->latest()
                ->paginate(20);

            return response()->json([
                'success' => true,
                'message' => 'Transactions retrieved successfully',
                'data' => $transactions,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve transactions',
                'data' => null,
            ], 500);
        }
    }

    /**
     * Show transaction detail
     */
    public function show(Request $request, $id)
    {
        try {
            $transaction = Transaction::where('user_id', $request->user()->id)
                ->with(['elderly', 'subscription.package'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Transaction details retrieved successfully',
                'data' => $transaction,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction not found',
                'data' => null,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve transaction details',
                'data' => null,
            ], 500);
        }
    }
}
