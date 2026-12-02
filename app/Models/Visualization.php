<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'analysis_id',
    'chart_type',
    'title',
    'x_column',
    'y_column',
    'chart_config',
])]
class Visualization extends Model
{
    protected function casts(): array
    {
        return [
            'chart_config' => 'array',
        ];
    }

    public function analysis()
    {
        return $this->belongsTo(Analysis::class);
    }
}