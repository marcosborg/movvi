<?php

namespace App\Http\Requests;

trait DriverContractFields
{
    use NormalizesDriverDates;

    protected function driverContractRules(): array
    {
        $date = 'date_format:' . config('panel.date_format');

        return [
            'identity_type' => ['required_without:contract_defaults.identification_type', 'in:CC,BI,TR,PASS'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'tvde_driver_certificate_expires_at' => ['nullable', $date],
            'residence_permit_expires_at' => ['required_if:identity_type,TR', 'nullable', $date],
            'passport_expires_at' => ['required_if:identity_type,PASS', 'nullable', $date],
            'generate_contract' => ['sometimes', 'boolean'],
            'contract_defaults' => ['sometimes', 'array:weekly_cedencia,commission_percent,vehicle_year,identification_type'],
            'contract_defaults.weekly_cedencia' => ['nullable', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'],
            'contract_defaults.commission_percent' => ['nullable', 'numeric', 'between:0,100', 'regex:/^\d+(\.\d{1,2})?$/'],
            'contract_defaults.vehicle_year' => ['nullable', 'integer', 'between:1900,' . (now()->year + 1)],
            'contract_defaults.identification_type' => ['nullable', 'in:CC,BI,TR,PASS'],
            'signed_at' => ['nullable', $date],
        ];
    }
}
