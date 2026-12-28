<?php

namespace App\Http\Requests;

use App\Models\VehicleExpense;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class StoreVehicleExpenseRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('vehicle_expense_create');
    }

    public function rules()
    {
        return [
            'expense_type' => [
                'required',
                'string',
                'max:255',
            ],
            'supplier_tax_id' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9][A-Za-z0-9 .-]*$/D'],
            'document_number' => ['nullable', 'string', 'max:120'],
            'general_fleet' => ['sometimes', 'boolean'],
            'vehicle_item_id' => ['required_unless:general_fleet,1', 'prohibited_if:general_fleet,1', 'nullable', 'integer'],
            'supplier' => [
                'nullable',
                'string',
                'max:255',
            ],
            'date' => [
                'required',
                'date_format:' . config('panel.date_format'),
            ],
            'files' => [
                'array',
            ],
            'value' => [
                'required',
            ],
            'vat' => [
                'numeric',
                'required',
            ],
        ];
    }
}
