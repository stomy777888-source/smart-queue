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
            'A' => [
                'name' => ['ar' => 'العيون', 'en' => 'Eyes', 'ur' => 'آنکھوں کا کلینک'],
                'location' => ['ar' => 'الدور الأول، ممر 1', 'en' => 'Floor 1, hall 1', 'ur' => 'پہلی منزل، راہداری 1'],
                'color' => '#1b62b5',
                'waiting' => 4,
            ],
            'B' => [
                'name' => ['ar' => 'الأسنان', 'en' => 'Dental', 'ur' => 'دانتوں کا کلینک'],
                'location' => ['ar' => 'الدور الأول، ممر 2', 'en' => 'Floor 1, hall 2', 'ur' => 'پہلی منزل، راہداری 2'],
                'color' => '#0b7a6b',
                'waiting' => 1,
            ],
            'C' => [
                'name' => ['ar' => 'العظام', 'en' => 'Orthopedics', 'ur' => 'ہڈیوں کا کلینک'],
                'location' => ['ar' => 'الدور الأرضي، ممر 5', 'en' => 'Ground, hall 5', 'ur' => 'گراؤنڈ فلور، راہداری 5'],
                'color' => '#b4490f',
                'waiting' => 0,
            ],
            'D' => [
                'name' => ['ar' => 'الأطفال', 'en' => 'Children', 'ur' => 'بچوں کا کلینک'],
                'location' => ['ar' => 'الدور الثاني، ممر 3', 'en' => 'Floor 2, hall 3', 'ur' => 'دوسری منزل، راہداری 3'],
                'color' => '#8b3a9e',
                'waiting' => 11,
            ],
        ];

        foreach ($clinics as $letter => $clinic) {
            $waiting = $clinic['waiting'];
            unset($clinic['waiting']);

            $clinic = Clinic::updateOrCreate(['letter' => $letter], $clinic);

            while ($clinic->tickets()->today()->count() < $waiting) {
                $clinic->issueTicket();
            }
        }
    }
}
