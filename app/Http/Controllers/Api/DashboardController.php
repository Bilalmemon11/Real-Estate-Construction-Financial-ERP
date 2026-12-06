<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Project;
use App\Models\Receivable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $projectId = $request->filled('project_id') && $request->input('project_id') !== 'all'
            ? (int) $request->input('project_id')
            : null;
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $receivableBase = Receivable::query()
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->when($startDate, fn ($q) => $q->whereDate('transaction_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('transaction_date', '<=', $endDate));

        $expenseBase = Expense::query()
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->when($startDate, fn ($q) => $q->whereDate('transaction_date', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('transaction_date', '<=', $endDate));

        $recCash = (float) (clone $receivableBase)->where('payment_mode', 'cash')->sum('amount');
        $recBank = (float) (clone $receivableBase)->where('payment_mode', 'bank')->sum('amount');
        $recGrand = $recCash + $recBank;
        $recCount = (clone $receivableBase)->count();

        $expCash = (float) (clone $expenseBase)->where('payment_mode', 'cash')->sum('amount');
        $expBank = (float) (clone $expenseBase)->where('payment_mode', 'bank')->sum('amount');
        $expGrand = $expCash + $expBank;
        $expCount = (clone $expenseBase)->count();

        $netCashBalance = $recCash - $expCash;
        $netBankBalance = $recBank - $expBank;
        $netLiquidity = $recGrand - $expGrand;

        $receivablesByCategory = (clone $receivableBase)
            ->selectRaw("
                category,
                COUNT(*) as count,
                SUM(amount) as total,
                SUM(CASE WHEN payment_mode = 'cash' THEN amount ELSE 0 END) as cash_total,
                SUM(CASE WHEN payment_mode = 'bank' THEN amount ELSE 0 END) as bank_total
            ")
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'category' => $row->category,
                'count' => (int) $row->count,
                'total' => round((float) $row->total, 2),
                'cash_total' => round((float) $row->cash_total, 2),
                'bank_total' => round((float) $row->bank_total, 2),
            ])
            ->values();

        $expensesByCategory = (clone $expenseBase)
            ->selectRaw("
                category,
                COUNT(*) as count,
                SUM(amount) as total,
                SUM(CASE WHEN payment_mode = 'cash' THEN amount ELSE 0 END) as cash_total,
                SUM(CASE WHEN payment_mode = 'bank' THEN amount ELSE 0 END) as bank_total
            ")
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'category' => $row->category,
                'count' => (int) $row->count,
                'total' => round((float) $row->total, 2),
                'cash_total' => round((float) $row->cash_total, 2),
                'bank_total' => round((float) $row->bank_total, 2),
            ])
            ->values();

        $projectsQuery = Project::query()->when($projectId, fn ($q) => $q->where('id', $projectId));
        $projects = $projectsQuery->orderBy('name')->get();

        $projectBreakdown = $projects->map(function (Project $project) use ($startDate, $endDate) {
            $pRec = $project->receivables()
                ->when($startDate, fn ($q) => $q->whereDate('transaction_date', '>=', $startDate))
                ->when($endDate, fn ($q) => $q->whereDate('transaction_date', '<=', $endDate))
                ->sum('amount');

            $pExp = $project->expenses()
                ->when($startDate, fn ($q) => $q->whereDate('transaction_date', '>=', $startDate))
                ->when($endDate, fn ($q) => $q->whereDate('transaction_date', '<=', $endDate))
                ->sum('amount');

            $budget = (float) $project->estimated_budget;
            $utilization = $budget > 0 ? round(((float) $pExp / $budget) * 100, 1) : 0;

            return [
                'id' => $project->id,
                'name' => $project->name,
                'location' => $project->location,
                'status' => $project->status,
                'estimated_budget' => round($budget, 2),
                'receivables_total' => round((float) $pRec, 2),
                'expenses_total' => round((float) $pExp, 2),
                'net_balance' => round((float) $pRec - (float) $pExp, 2),
                'budget_utilization' => $utilization,
            ];
        })->values();

        $allProjectsCount = Project::count();
        $activeProjectsCount = Project::whereIn('status', ['planning', 'in_progress', 'finishing'])->count();
        $completedProjectsCount = Project::where('status', 'completed')->count();

        $recentReceivables = (clone $receivableBase)
            ->with('project:id,name')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Receivable $r) => [
                'id' => $r->id,
                'type' => 'receivable',
                'project_name' => $r->project?->name ?? 'N/A',
                'party_name' => $r->payer_name,
                'sub_label' => $r->unit_reference,
                'category' => $r->category,
                'payment_mode' => $r->payment_mode,
                'reference' => $r->reference_no,
                'amount' => round((float) $r->amount, 2),
                'transaction_date' => $r->transaction_date?->format('Y-m-d'),
            ]);

        $recentExpenses = (clone $expenseBase)
            ->with('project:id,name')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Expense $e) => [
                'id' => $e->id,
                'type' => 'expense',
                'project_name' => $e->project?->name ?? 'N/A',
                'party_name' => $e->vendor_name,
                'sub_label' => $e->voucher_no,
                'category' => $e->category,
                'payment_mode' => $e->payment_mode,
                'reference' => $e->voucher_no,
                'amount' => round((float) $e->amount, 2),
                'transaction_date' => $e->transaction_date?->format('Y-m-d'),
            ]);

        $recentTransactions = $recentReceivables
            ->concat($recentExpenses)
            ->sortByDesc('transaction_date')
            ->take(8)
            ->values();

        return response()->json([
            'filters' => [
                'project_id' => $projectId,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'receivables' => [
                'cash_total' => round($recCash, 2),
                'bank_total' => round($recBank, 2),
                'grand_total' => round($recGrand, 2),
                'count' => $recCount,
            ],
            'expenses' => [
                'cash_total' => round($expCash, 2),
                'bank_total' => round($expBank, 2),
                'grand_total' => round($expGrand, 2),
                'count' => $expCount,
            ],
            'balances' => [
                'net_cash_balance' => round($netCashBalance, 2),
                'net_bank_balance' => round($netBankBalance, 2),
                'net_liquidity' => round($netLiquidity, 2),
            ],
            'projects' => [
                'total_count' => $allProjectsCount,
                'active_count' => $activeProjectsCount,
                'completed_count' => $completedProjectsCount,
                'filtered_count' => $projects->count(),
                'total_budget' => round((float) $projects->sum('estimated_budget'), 2),
                'breakdown' => $projectBreakdown,
            ],
            'receivables_by_category' => $receivablesByCategory,
            'expenses_by_category' => $expensesByCategory,
            'recent_transactions' => $recentTransactions,
        ]);
    }
}
