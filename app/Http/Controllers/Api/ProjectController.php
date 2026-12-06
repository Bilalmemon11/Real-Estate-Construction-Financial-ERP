<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Project::query()
            ->withCount(['receivables', 'expenses'])
            ->withSum('receivables as receivables_sum', 'amount')
            ->withSum('expenses as expenses_sum', 'amount');

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('location', 'like', "%{$term}%");
            });
        }

        $projects = $query->orderByDesc('id')->get()->map(function (Project $project) {
            $recSum = round((float) ($project->receivables_sum ?? 0), 2);
            $expSum = round((float) ($project->expenses_sum ?? 0), 2);
            $budget = round((float) $project->estimated_budget, 2);

            return [
                'id' => $project->id,
                'name' => $project->name,
                'location' => $project->location,
                'estimated_budget' => $budget,
                'start_date' => $project->start_date?->format('Y-m-d'),
                'status' => $project->status,
                'receivables_count' => (int) $project->receivables_count,
                'expenses_count' => (int) $project->expenses_count,
                'receivables_sum' => $recSum,
                'expenses_sum' => $expSum,
                'net_balance' => round($recSum - $expSum, 2),
                'budget_utilization' => $budget > 0 ? round(($expSum / $budget) * 100, 1) : 0,
                'created_at' => $project->created_at?->toISOString(),
            ];
        });

        return response()->json([
            'data' => $projects,
            'summary' => [
                'total_count' => $projects->count(),
                'active_count' => $projects->whereIn('status', ['planning', 'in_progress', 'finishing'])->count(),
                'total_budget' => round((float) $projects->sum('estimated_budget'), 2),
                'total_receivables' => round((float) $projects->sum('receivables_sum'), 2),
                'total_expenses' => round((float) $projects->sum('expenses_sum'), 2),
            ],
        ]);
    }

    public function store(ProjectRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['estimated_budget'] = $data['estimated_budget'] ?? 0;

        $project = Project::create($data);

        return response()->json([
            'message' => 'Project created successfully.',
            'data' => $project,
        ], 201);
    }

    public function show(Project $project): JsonResponse
    {
        $project->loadCount(['receivables', 'expenses'])
            ->loadSum('receivables as receivables_sum', 'amount')
            ->loadSum('expenses as expenses_sum', 'amount');

        return response()->json([
            'data' => $project,
        ]);
    }

    public function update(ProjectRequest $request, Project $project): JsonResponse
    {
        $data = $request->validated();
        $data['estimated_budget'] = $data['estimated_budget'] ?? 0;

        $project->update($data);

        return response()->json([
            'message' => 'Project updated successfully.',
            'data' => $project->fresh(),
        ]);
    }

    public function destroy(Project $project): JsonResponse
    {
        $name = $project->name;
        $project->delete();

        return response()->json([
            'message' => "Project '{$name}' and its linked ledger records were deleted.",
        ]);
    }
}
