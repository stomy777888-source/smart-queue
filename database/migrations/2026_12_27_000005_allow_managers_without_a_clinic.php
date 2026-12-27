<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A manager sees the statistics of the whole hospital and does not sit in a room
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('clinic_id')->nullable()->change();
            $table->unsignedTinyInteger('room')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('clinic_id')->nullable(false)->change();
            $table->unsignedTinyInteger('room')->nullable(false)->change();
        });
    }
};
