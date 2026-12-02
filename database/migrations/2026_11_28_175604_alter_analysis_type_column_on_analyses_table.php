<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE analyses MODIFY COLUMN analysis_type VARCHAR(50) NOT NULL DEFAULT 'descriptive'");
        DB::statement("ALTER TABLE visualizations MODIFY COLUMN chart_type VARCHAR(50) NOT NULL DEFAULT 'bar'");
    }

    public function down(): void
    {
        //
    }
};