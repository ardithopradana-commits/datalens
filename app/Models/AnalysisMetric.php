<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'analysis_id',
    'column_name',
    'metric_name',
    'value_numeric',
    'value_text',
])]
class AnalysisMetric extends Model
{
    public function analysis()
    {
        return $this->belongsTo(Analysis::class);
    }
}