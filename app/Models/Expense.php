<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'Cement & Steel',
        'Bricks, Sand & Crush',
        'Labor & Contractors',
        'Electrical & Plumbing',
        'Tiles, Paint & Finishing',
        'Map Approvals & Legal',
        'Machinery, Transport & Fuel',
        'Site Office & Misc',
    ];

    public const PAYMENT_MODES = ['cash', 'bank'];

    protected $fillable = [
        'project_id',
        'vendor_name',
        'category',
        'payment_mode',
        'voucher_no',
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
