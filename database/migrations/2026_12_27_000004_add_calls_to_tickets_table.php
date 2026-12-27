<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('called_by')->nullable()->after('status')->constrained('users');
            $table->unsignedTinyInteger('room')->nullable()->after('called_by');  // saved here too, because employees can change rooms
            $table->timestamp('called_at')->nullable()->after('room');            // the first call
            $table->timestamp('last_call_at')->nullable()->after('called_at');    // the screen shows the newest call first
            $table->timestamp('finished_at')->nullable()->after('last_call_at');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('called_by');
            $table->dropColumn(['room', 'called_at', 'last_call_at', 'finished_at']);
        });
    }
};
