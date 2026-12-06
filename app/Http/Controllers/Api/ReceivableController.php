<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReceivableRequest;
use App\Models\Receivable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReceivableController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Receivable::query()->with('project:id,name');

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
                $q->where('payer_name', 'like', "%{$term}%")
                    ->orWhere('unit_reference', 'like', "%{$term}%")
                    ->orWhere('reference_no', 'like', "%{$term}%")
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

    public function store(ReceivableRequest $request): JsonResponse
    {
        $receivable = Receivable::create($request->validated());
        $receivable->load('project:id,name');

        return response()->json([
            'message' => 'Receivable recorded successfully.',
            'data' => $receivable,
        ], 201);
    }

    public function show(Receivable $receivable): JsonResponse
    {
        $receivable->load('project:id,name');

        return response()->json([
            'data' => $receivable,
        ]);
    }

    public function update(ReceivableRequest $request, Receivable $receivable): JsonResponse
    {
        $receivable->update($request->validated());
        $receivable->load('project:id,name');

        return response()->json([
            'message' => 'Receivable updated successfully.',
            'data' => $receivable,
        ]);
    }

    public function destroy(Receivable $receivable): JsonResponse
    {
        $receivable->delete();

        return response()->json([
            'message' => 'Receivable deleted successfully.',
        ]);
    }
}
