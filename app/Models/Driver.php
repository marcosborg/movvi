<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    use SoftDeletes, HasFactory;

    public $table = 'drivers';

    protected $hidden = ['nationality', 'contract_defaults', 'birth_date', 'driving_license_issued_at'];

    protected $dates = [
        'start_date',
        'end_date',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $fillable = [
        'nationality',
        'user_id',
        'code',
        'name',
        'card_id',
        'electric_id',
        'tool_card_id',
        'local_id',
        'contract_vat_id',
        'receipt_vat_rate',
        'start_date',
        'end_date',
        'reason',
        'phone',
        'payment_vat',
        'citizen_card',
        'birth_date',
        'email',
        'iban',
        'swift',
        'address',
        'zip',
        'city',
        'state_id',
        'driver_license',
        'driving_license_issued_at',
        'tvde_certificate_number',
        'driver_vat',
        'uber_uuid',
        'bolt_name',
        'bolt_individual_id',
        'license_plate',
        'brand',
        'model',
        'notes',
        'half_tolls',
        'pays_fuel',
        'company_id',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'contract_defaults' => 'array',
        'half_tolls' => 'boolean',
        'pays_fuel' => 'boolean',
        'receipt_vat_rate' => 'decimal:2',
    ];

    public function newEloquentBuilder($query)
    {
        return new DriverBuilder($query);
    }

    protected static function booted(): void
    {
        static::deleting(function (Driver $driver) {
            DriverStatusAudit::record($driver, 'delete_blocked');

            return false;
        });
        static::restoring(function (Driver $driver) {
            $driver->state_id = 2;
        });
        static::updated(function (Driver $driver) {
            $before = (int) $driver->getRawOriginal('state_id');
            $after = (int) $driver->state_id;
            if ($driver->wasChanged('deleted_at') && ! $driver->trashed()) {
                DriverStatusAudit::record($driver, 'restored');
            } elseif ($driver->wasChanged('state_id') && $before !== $after) {
                DriverStatusAudit::record($driver, match ($after) {
                    2 => 'deactivated',
                    1 => 'reactivated',
                    default => 'state_changed',
                });
            }
        });
    }

    public function scopeMatchingIdentity($query, string $keyword)
    {
        $keyword = trim($keyword);
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!' . $format, $keyword);
            if ($date && $date->format($format) === $keyword) {
                return $query->where('drivers.birth_date', $date->format('Y-m-d'));
            }
        }

        $number = strtoupper(str_replace([' ', '-', '.', '/'], '', $keyword));
        if (! preg_match('/^[A-Z0-9]+$/D', $number)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($identity) use ($number) {
            foreach (['driver_vat', 'driver_license', 'tvde_certificate_number'] as $field) {
                $identity->orWhereRaw(
                    "UPPER(REPLACE(REPLACE(REPLACE(REPLACE(drivers.$field, ' ', ''), '-', ''), '.', ''), '/', '')) LIKE ?",
                    ['%' . $number . '%']
                );
            }
        });
    }

    public function suggestedReceiptVat(float $base): ?float
    {
        $rate = (float) $this->receipt_vat_rate;

        return $rate > 0 ? round(max(0, $base) * $rate / 100, 2) : null;
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function driverDocuments()
    {
        return $this->hasMany(Document::class, 'driver_id', 'id');
    }

    public function uploadedDriverDocuments()
    {
        return $this->hasMany(DriverDocument::class, 'driver_id', 'id');
    }

    public function driverReceipts()
    {
        return $this->hasMany(Receipt::class, 'driver_id', 'id');
    }

    public function adminContracts()
    {
        return $this->hasMany(AdminContract::class, 'driver_id');
    }

    public function movviChargeEntries()
    {
        return $this->hasMany(MovviChargeEntry::class);
    }

    public function alerts()
    {
        return $this->hasMany(DriverAlert::class, 'driver_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function card()
    {
        return $this->belongsTo(Card::class, 'card_id');
    }

    public function electric()
    {
        return $this->belongsTo(Electric::class, 'electric_id');
    }

    public function tool_card()
    {
        return $this->belongsTo(TollCard::class, 'tool_card_id');
    }

    public function local()
    {
        return $this->belongsTo(Local::class, 'local_id');
    }

    public function contract_type()
    {
        return $this->belongsTo(ContractType::class, 'contract_type_id');
    }

    public function contract_vat()
    {
        return $this->belongsTo(ContractVat::class, 'contract_vat_id');
    }

    public function getStartDateAttribute($value)
    {
        return $value ? Carbon::parse($value)->format(config('panel.date_format')) : null;
    }

    public function setStartDateAttribute($value)
    {
        $this->attributes['start_date'] = $value ? Carbon::createFromFormat(config('panel.date_format'), $value)->format('Y-m-d') : null;
    }

    public function getEndDateAttribute($value)
    {
        return $value ? Carbon::parse($value)->format(config('panel.date_format')) : null;
    }

    public function setEndDateAttribute($value)
    {
        $this->attributes['end_date'] = $value ? Carbon::createFromFormat(config('panel.date_format'), $value)->format('Y-m-d') : null;
    }

    public function state()
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function team()
    {
        return $this->hasMany(Team::class);
    }

    public function vehicle()
    {
        return $this->hasOne(VehicleItem::class);
    }

    public function cards()
    {
        return $this->belongsToMany(Card::class);
    }

    public function vehicleUsages()
    {
        return $this->hasMany(VehicleUsage::class, 'driver_id', 'id');
    }

    public function referralsMade()
    {
        return $this->hasMany(DriverReferral::class, 'referrer_driver_id');
    }

    public function referralReceived()
    {
        return $this->hasOne(DriverReferral::class, 'referred_driver_id');
    }

    public function scopeDirectoryFilters($query, $state, $assignment)
    {
        if (in_array($state, ['1', '2'], true)) {
            $query->where('drivers.state_id', $state);
        }
        // Keep both sources of the plates column within the company scope.
        if ($assignment === 'with') {
            $query->where(fn ($q) => $q->has('vehicles')->orHas('activeVehicleUsages.vehicle_item'));
        } elseif ($assignment === 'without') {
            $query->doesntHave('vehicles')->doesntHave('activeVehicleUsages.vehicle_item');
        }

        return $query;
    }

    public function activeVehicleUsages()
    {
        return $this->hasMany(VehicleUsage::class, 'driver_id', 'id')
            ->where('start_date', '<=', now())
            ->where(function ($query) {
                $query->whereNull('end_date')->orWhere('end_date', '>=', now());
            })
            ->where(function ($query) {
                $query->where('usage_exceptions', 'usage')->orWhereNull('usage_exceptions');
            });
    }

    public function vehicles()
    {
        return $this->hasMany(VehicleItem::class, 'driver_id', 'id');
    }

    public function boltIdentifiers(): array
    {
        return collect([
            $this->bolt_individual_id,
            $this->bolt_name,
        ])
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value) => trim((string) $value))
            ->unique()
            ->values()
            ->all();
    }

    public function matchesBoltIdentifier(?string $driverCode): bool
    {
        $normalized = trim((string) $driverCode);

        if ($normalized === '') {
            return false;
        }

        return in_array($normalized, $this->boltIdentifiers(), true);
    }

    public function getEffectiveEmailAttribute(): ?string
    {
        $driverEmail = trim((string) $this->email);
        if ($driverEmail !== '') {
            return $driverEmail;
        }

        $userEmail = trim((string) optional($this->user)->email);

        return $userEmail !== '' ? $userEmail : null;
    }

    public function billableFuelAmount(float $amount): float
    {
        return $this->pays_fuel ? $amount : 0.0;
    }

}
