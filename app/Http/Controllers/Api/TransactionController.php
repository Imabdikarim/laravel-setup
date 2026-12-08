<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['nullable', 'string', 'regex:/\A-?\d{1,12}(?:\.\d{1,2})?\z/'],
            'phone' => ['nullable', 'string', 'regex:/\A\+?\d{7,15}\z/'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'code' => ['nullable', 'string', 'max:64'],
            'raw' => ['nullable', 'string', 'max:2000'],
        ]);

        $transaction = Transaction::create($validated + ['amount' => null, 'phone' => null, 'date' => null, 'code' => null, 'raw' => null]);

        return response()->json([
            'message' => 'saved',
            'data' => $transaction,
        ], 201);
    }

    public function index(): JsonResponse
    {
        $transactions = Transaction::query()
            ->select(['id', 'amount', 'phone', 'date', 'code', 'raw', 'created_at', 'updated_at'])
            ->orderByDesc('id')
            ->get();

        return response()->json($transactions);
    }
}
