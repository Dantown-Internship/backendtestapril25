<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Str;

class Model extends EloquentModel
{
    protected bool $hasUuidColumn = true;

    protected string $uuidColumn = 'uuid';

    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $model) {
            if ($model->hasUuidColumn && empty($model->attributes[$model->uuidColumn])) {
                $model->attributes[$model->uuidColumn] = Str::uuid()->toString();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return $this->uuidColumn;
    }
}
