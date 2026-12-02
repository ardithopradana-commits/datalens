<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'dataset_id',
    'user_id',
    'analysis_type',
    'status',
    'parameters',
    'executed_at',
])]
class Analysis extends Model
{
    protected function casts(): array
    {
        return [
            'parameters' => 'array',
            'executed_at' => 'datetime',
        ];
    }

    public function dataset()
    {
        return $this->belongsTo(Dataset::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function metrics()
    {
        return $this->hasMany(AnalysisMetric::class);
    }
    public function visualizations()
    {
        return $this->hasMany(Visualization::class);
    }
    public function reports()
    {
        return $this->hasMany(Report::class);
    }
}