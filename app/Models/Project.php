<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    public const STATUSES = [
        'planning' => 'Planning',
        'in_progress' => 'In Progress',
        'finishing' => 'Finishing',
        'completed' => 'Completed',
    ];

    protected $fillable = [
        'name',
        'location',
        'estimated_budget',
        'start_date',
        'status',
    ];

    protected $casts = [
        'estimated_budget' => 'float',
        'start_date' => 'date:Y-m-d',
    ];

    public function receivables(): HasMany
    {
        return $this->hasMany(Receivable::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
