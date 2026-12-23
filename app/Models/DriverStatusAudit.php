<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DriverStatusAudit extends Model
{
    public $timestamps = false;

    protected $casts = ['created_at' => 'datetime'];

    public const LABELS = [
        'delete_blocked' => 'Tentativa de eliminação bloqueada',
        'deactivated' => 'Desativação',
        'reactivated' => 'Reativação',
        'restored' => 'Recuperação como inativo',
        'state_changed' => 'Alteração de estado',
    ];

    public static function record(Driver $driver, string $action): void
    {
        $actor = auth()->user();
        $audit = new self();
        $audit->driver_id = $driver->id;
        $audit->company_id = $driver->company_id;
        $audit->user_id = $actor?->id;
        $audit->actor_name = $actor?->name;
        $audit->action = $action;
        $audit->previous_state = $driver->getRawOriginal('state_id');
        $audit->new_state = $driver->state_id;
        $audit->created_at = now();
        $audit->saveOrFail();
    }
}
