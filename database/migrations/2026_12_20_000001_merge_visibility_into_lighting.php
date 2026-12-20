<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// "Visibilidade" became part of "Iluminação e visibilidade" on 2026-12-20.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('points')->where('category', 'visibility')->update(['category' => 'lighting']);
    }

    public function down(): void
    {
        // The merge can't be told apart afterwards, so there's nothing to undo.
    }
};
