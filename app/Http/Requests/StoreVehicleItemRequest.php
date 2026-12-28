<?php

namespace App\Http\Requests;

use App\Models\VehicleItem;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

class StoreVehicleItemRequest extends FormRequest
{
    public function authorize()
    {
        return Gate::allows('vehicle_item_create');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('vin'))) {
            $this->merge(['vin' => strtoupper(trim((string) $this->input('vin'))) ?: null]);
        }
    }

    public function rules()
    {
        return [
            'company_id' => [
                'required_without:license_plate', 'nullable',
                'integer',
                'exists:companies,id',
            ],
            'vehicle_brand_id' => [
                'required',
                'integer',
            ],
            'vehicle_model_id' => [
                'required',
                'integer',
            ],
            'year' => [
                'string',
                'required',
            ],
            'license_plate' => ['required_without:vin', 'nullable', 'string', 'max:32'],
            'vin' => ['nullable', 'string', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/D',
                \Illuminate\Validation\Rule::unique('vehicle_items', 'vin')->ignore($this->route('vehicle_item') instanceof VehicleItem ? $this->route('vehicle_item') : null)],
            'documents' => [
                'array',
            ],
            'acquisition_value' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'acquisition_date' => [
                'nullable',
                'date_format:' . config('panel.date_format'),
            ],
            'sale_value' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'sale_date' => [
                'nullable',
                'date_format:' . config('panel.date_format'),
            ],
            'fuel_card_id' => [
                'nullable',
                'integer',
                'exists:cards,id',
            ],
            'suspended' => [
                'boolean',
            ],
            'is_service_vehicle' => ['boolean'],
        ];
    }
}
