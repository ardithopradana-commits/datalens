<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'dataset_id',
    'user_id',
    'missing_values_count',
    'duplicate_rows_count',
    'empty_rows_count',
    'actions',
    'cleaned_file_path',
])]
class CleaningReport extends Model
{
    protected function casts(): array
    {
        return [
            'actions' => 'array',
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
}