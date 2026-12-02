<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'user_id',
    'name',
    'description',
    'original_filename',
    'file_path',
    'file_size',
    'row_count',
    'column_count',
    'status',
])]
class Dataset extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function columns()
    {
        return $this->hasMany(DatasetColumn::class);
    }
    public function cleaningReports()
    {
        return $this->hasMany(CleaningReport::class);
    }
    public function analyses()
    {
        return $this->hasMany(Analysis::class);
    }
}