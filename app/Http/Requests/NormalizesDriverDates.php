<?php

namespace App\Http\Requests;

trait NormalizesDriverDates
{
    protected function prepareForValidation(): void
    {
        $normalize = static function ($value) {
            if (is_string($value) && preg_match('~^(\d{2})/(\d{2})/(\d{4})$~D', $value, $m)) {
                return $m[3].'-'.$m[1].'-'.$m[2];
            }
            return $value;
        };
        $fields = ['start_date','end_date','birth_date','driving_license_issued_at','signed_at',
            'driving_license_expires_at','citizen_card_expires_at','tvde_driver_certificate_expires_at',
            'residence_permit_expires_at','passport_expires_at'];
        $this->merge(array_map($normalize, $this->only($fields)));
        if (is_array($this->input('document_expiries'))) {
            $this->merge(['document_expiries'=>array_map($normalize, $this->input('document_expiries'))]);
        }
    }
}
