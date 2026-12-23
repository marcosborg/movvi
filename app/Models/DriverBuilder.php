<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use LogicException;

class DriverBuilder extends Builder
{
    // Bulk operations bypass model events. Never delete or bulk-restore drivers.
    public function delete()
    {
        throw new LogicException('Desative o motorista em vez de eliminar a ficha.');
    }

    public function forceDelete()
    {
        return $this->delete();
    }

    public function update(array $values)
    {
        foreach ($values as $column => $value) {
            if (in_array($column, ['deleted_at', 'drivers.deleted_at'], true)
                && ($value !== null || ! $this->model->exists || ! $this->model->isDirty('deleted_at'))) {
                throw new LogicException('A recuperação exige uma ficha individual.');
            }
            if (in_array($column, ['state_id', 'drivers.state_id'], true) && ! $this->model->exists) {
                throw new LogicException('Altere o estado na ficha individual do motorista.');
            }
        }

        return parent::update($values);
    }
}
