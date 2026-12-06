<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExpenseRequest;
use App\Models\Expense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Expense::query()->with('project:id,name');

        if ($request->filled('project_id') && $request->input('project_id') !== 'all') {
            $query->where('project_id', (int) $request->input('project_id'));
        }

        if ($request->filled('category') && $request->input('category') !== 'all') {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('payment_mode') && $request->input('payment_mode') !== 'all') {
            $query->where('payment_mode', $request->input('payment_mode'));
        }

        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->input('end_date'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('vendor_name', 'like', "%{$term}%")
                    ->orWhere('voucher_no', 'like', "%{$term}%")
                    ->orWhere('category', 'like', "%{$term}%")
                    ->orWhere('notes', 'like', "%{$term}%")
                    ->orWhereHas('project', fn ($pq) => $pq->where('name', 'like', "%{$term}%"));
            });
        }

        $items = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        $cashTotal = round((float) $items->where('payment_mode', 'cash')->sum('amount'), 2);
        $bankTotal = round((float) $items->where('payment_mode', 'bank')->sum('amount'), 2);

        return response()->json([
            'data' => $items,
            'summary' => [
                'cash_total' => $cashTotal,
                'bank_total' => $bankTotal,
                'grand_total' => round($cashTotal + $bankTotal, 2),
                'count' => $items->count(),
            ],
        ]);
    }

    public function store(ExpenseRequest $request): JsonResponse
    {
        $expense = Expense::create($request->validated());
        $expense->load('project:id,name');

        return response()->json([
            'message' => 'Expense recorded successfully.',
            'data' => $expense,
        ], 201);
    }

    public function show(Expense $expense): JsonResponse
    {
        $expense->load('project:id,name');

        return response()->json([
            'data' => $expense,
        ]);
    }

    public function update(ExpenseRequest $request, Expense $expense): JsonResponse
    {
        $expense->update($request->validated());
        $expense->load('project:id,name');

        return response()->json([
            'message' => 'Expense updated successfully.',
            'data' => $expense,
        ]);
    }

    public function destroy(Expense $expense): JsonResponse
    {
        $expense->delete();

        return response()->json([
            'message' => 'Expense deleted successfully.',
        ]);
    }
}
