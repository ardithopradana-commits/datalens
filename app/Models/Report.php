<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'analysis_id',
    'user_id',
    'title',
    'file_path',
    'generated_at',
])]
class Report extends Model
{
    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
        ];
    }

    public function analysis()
    {
        return $this->belongsTo(Analysis::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}