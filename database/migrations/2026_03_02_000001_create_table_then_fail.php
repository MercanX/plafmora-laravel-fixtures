<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // First statement succeeds (MySQL commits DDL at once), the second one
    // fails: the database is changed only in part (B2 M6).
    public function up(): void
    {
        Schema::create('fixture_partial', function (Blueprint $table) {
            $table->id();
        });
        DB::statement('ALTER TABLE fixture_no_such_table ADD COLUMN never INT');
    }

    public function down(): void
    {
        Schema::dropIfExists('fixture_partial');
    }
};
