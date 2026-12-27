<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The statistics read every clinic for some days, so the search starts from the day
        Schema::table('tickets', fn (Blueprint $table) => $table->index(['day', 'status']));
    }

    public function down(): void
    {
        Schema::table('tickets', fn (Blueprint $table) => $table->dropIndex(['day', 'status']));
    }
};
