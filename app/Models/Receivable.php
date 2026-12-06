<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receivable extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'Booking Advance',
        'Down Payment',
        'Monthly/Quarterly Installment',
        'Possession Payment',
        'Plot/Flat Transfer Fee',
        'Investor Capital',
    ];

    public const PAYMENT_MODES = ['cash', 'bank'];

    protected $fillable = [
        'project_id',
        'payer_name',
        'unit_reference',
        'category',
        'payment_mode',
        'reference_no',
        'amount',
        'transaction_date',
        'notes',
    ];

    protected $casts = [
        'project_id' => 'integer',
        'amount' => 'float',
        'transaction_date' => 'date:Y-m-d',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
