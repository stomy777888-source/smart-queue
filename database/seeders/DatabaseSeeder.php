<?php

namespace Database\Seeders;

use App\Models\Clinic;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Four clinics, with some patients already waiting. Safe to run again.
     */
    public function run(): void
    {
        $clinics = [
            // letter => name, location, line colour, patients waiting
            'A' => ['العيون', 'الدور الأول، ممر 1', '#1b62b5', 4],
            'B' => ['الأسنان', 'الدور الأول، ممر 2', '#0b7a6b', 1],
            'C' => ['العظام', 'الدور الأرضي، ممر 5', '#b4490f', 0],
            'D' => ['الأطفال', 'الدور الثاني، ممر 3', '#8b3a9e', 11],
        ];

        foreach ($clinics as $letter => [$name, $location, $color, $waiting]) {
            $clinic = Clinic::updateOrCreate(['letter' => $letter], compact('name', 'location', 'color'));

            while ($clinic->tickets()->today()->count() < $waiting) {
                $clinic->issueTicket();
            }
        }
    }
}
