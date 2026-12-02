<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'dataset_id',
    'column_name',
    'data_type',
    'ordinal_position',
    'missing_count',
    'unique_count',
])]
class DatasetColumn extends Model
{
    public function dataset()
    {
        return $this->belongsTo(Dataset::class);
    }
}