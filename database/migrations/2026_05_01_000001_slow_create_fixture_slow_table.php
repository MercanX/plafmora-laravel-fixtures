<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Waits 120 seconds before the change, so that the deploy can be stopped
    // or the broker killed while the migration runs (B2 M7, B1 B9).
    public function up(): void
    {
        sleep(120);
        Schema::create('fixture_slow', function (Blueprint $table) {
            $table->id();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixture_slow');
    }
};
