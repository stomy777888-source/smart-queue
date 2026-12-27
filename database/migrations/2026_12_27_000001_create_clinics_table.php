<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->json('name');                       // {"ar": "العيون", "en": "Eyes"}
            $table->char('letter', 1)->unique();        // the first part of every number: A007
            $table->json('location')->nullable();       // where the patient should wait
            $table->char('color', 7);                   // the clinic's line on every screen
            $table->boolean('is_open')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinics');
    }
};
