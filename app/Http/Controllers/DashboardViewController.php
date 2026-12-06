<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Project;
use App\Models\Receivable;
use Illuminate\View\View;

class DashboardViewController extends Controller
{
    public function index(): View
    {
        return view('dashboard', [
            'projectStatuses' => Project::STATUSES,
            'receivableCategories' => Receivable::CATEGORIES,
            'expenseCategories' => Expense::CATEGORIES,
        ]);
    }
}
