<?php

namespace App\Http\Requests;

trait NormalizesDriverDates
{
    protected function prepareForValidation(): void
    {
        $normalize = static function ($value) {
            if (!is_string($value)) {
                return $value;
            }

            $value = trim($value);
            if (preg_match('~^(\d{4})([/.-])(\d{1,2})\2(\d{1,2})$~D', $value, $parts)) {
                [, $year, , $month, $day] = $parts;
            } elseif (preg_match('~^(\d{1,2})([/.-])(\d{1,2})\2(\d{4})$~D', $value, $parts)) {
                [, $month, , $day, $year] = $parts;
                // The form is month-first. Accept day-first only when unambiguous.
                if ((int) $month > 12) {
                    [$month, $day] = [$day, $month];
                }
            } else {
                return $value;
            }

            // Keep impossible dates invalid for Laravel's strict date_format rule.
            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        };
        $fields = ['start_date','end_date','birth_date','driving_license_issued_at','signed_at',
            'driving_license_expires_at','citizen_card_expires_at','tvde_driver_certificate_expires_at',
            'residence_permit_expires_at','passport_expires_at'];
        $this->merge(array_map($normalize, $this->only($fields)));
        if (is_array($this->input('document_expiries'))) {
            $this->merge(['document_expiries'=>array_map($normalize, $this->input('document_expiries'))]);
        }
    }

    public function messages(): array
    {
        return ['date_format' => 'Indique uma data válida em mês/dia/ano (ex. 12/31/2030) ou ano-mês-dia (2030-12-31).'];
    }
}
