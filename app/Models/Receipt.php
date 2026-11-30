<?php

namespace App\Models;

use DateTimeInterface;
use App\Services\PaidDriverWeek;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Receipt extends Model implements HasMedia
{
    use SoftDeletes, InteractsWithMedia, HasFactory;

    public $table = 'receipts';

    protected $appends = [
        'file',
    ];

    protected $dates = [
        'verified_at',
        'balance_applied_at',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $fillable = [
        'driver_id',
        'value',
        'balance',
        'verified_value',
        'verified',
        'verified_at',
        'verified_by',
        'balance_applied_at',
        'paid',
        'amount_transferred',
        'tvde_week_id',
        'submitted_by_admin',
        'processed_as',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'verified' => 'boolean',
        'paid' => 'boolean',
        'verified_at' => 'datetime',
        'balance_applied_at' => 'datetime',
        'invoice_vat' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $receipt) {
            if ($receipt->getOriginal('paid') && $receipt->isDirty([
                'driver_id', 'tvde_week_id', 'paid', 'verified', 'value', 'balance', 'verified_value',
                'amount_transferred', 'invoice_vat', 'verified_at', 'verified_by', 'balance_applied_at', 'deleted_at',
            ])) {
                PaidDriverWeek::assertRecordOpen($receipt);
            }
        });
        static::deleting(function (self $receipt) {
            if ($receipt->paid) {
                PaidDriverWeek::assertRecordOpen($receipt);
            }
        });
    }

    public function scopeLatestVerifiedForWeeks(Builder $query, array $weekIds, ?int $companyId): Builder
    {
        $latestIds = static::query()->selectRaw('MAX(id)')
            ->where('verified', true)
            ->whereIn('tvde_week_id', $weekIds)
            ->groupBy('driver_id', 'tvde_week_id');

        return $query->whereIn('receipts.id', $latestIds)
            ->when($companyId, fn ($receipts) => $receipts->whereHas(
                'driver',
                fn ($drivers) => $drivers->withTrashed()->where('company_id', $companyId)
            ));
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function getFileAttribute()
    {
        return $this->getMedia('file')->last();
    }

    public function tvde_week()
    {
        return $this->belongsTo(TvdeWeek::class, 'tvde_week_id');
    }

}
