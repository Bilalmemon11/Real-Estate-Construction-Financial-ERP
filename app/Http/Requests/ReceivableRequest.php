<?php

namespace App\Http\Requests;

use App\Models\Receivable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReceivableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'payer_name' => ['required', 'string', 'max:255'],
            'unit_reference' => ['nullable', 'string', 'max:100'],
            'category' => ['required', 'string', 'max:100'],
            'payment_mode' => ['required', 'string', Rule::in(Receivable::PAYMENT_MODES)],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
