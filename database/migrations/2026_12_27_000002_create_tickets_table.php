<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->ulid('code')->unique();                // the long random code in the patient's link
            $table->foreignId('clinic_id')->constrained();
            $table->date('day');                           // numbers start again from 1 every day
            $table->unsignedSmallInteger('number');
            $table->string('status', 10)->default('waiting');
            $table->timestamps();

            // The database itself refuses the same number twice in one clinic on one day
            $table->unique(['clinic_id', 'day', 'number']);
            $table->index(['clinic_id', 'day', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
