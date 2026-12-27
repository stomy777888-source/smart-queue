<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents; // no page is open yet, so there is nobody to tell

    /**
     * Four clinics with their employees, and some patients already waiting. Safe to run again.
     */
    public function run(): void
    {
        $clinics = [
            'A' => [
                'name' => ['ar' => 'العيون', 'en' => 'Eyes', 'ur' => 'آنکھوں کا کلینک'],
                'location' => ['ar' => 'الدور الأول، ممر 1', 'en' => 'Floor 1, hall 1', 'ur' => 'پہلی منزل، راہداری 1'],
                'color' => '#1b62b5',
                'staff' => ['سارة', 'خالد'], // one in each room
                'waiting' => 4,
            ],
            'B' => [
                'name' => ['ar' => 'الأسنان', 'en' => 'Dental', 'ur' => 'دانتوں کا کلینک'],
                'location' => ['ar' => 'الدور الأول، ممر 2', 'en' => 'Floor 1, hall 2', 'ur' => 'پہلی منزل، راہداری 2'],
                'color' => '#007a5c',
                'staff' => ['نورة'], // one in each room
                'waiting' => 1,
            ],
            'C' => [
                'name' => ['ar' => 'العظام', 'en' => 'Orthopedics', 'ur' => 'ہڈیوں کا کلینک'],
                'location' => ['ar' => 'الدور الأرضي، ممر 5', 'en' => 'Ground, hall 5', 'ur' => 'گراؤنڈ فلور، راہداری 5'],
                'color' => '#b4490f',
                'staff' => ['فهد'], // one in each room
                'waiting' => 0,
            ],
            'D' => [
                'name' => ['ar' => 'الأطفال', 'en' => 'Children', 'ur' => 'بچوں کا کلینک'],
                'location' => ['ar' => 'الدور الثاني، ممر 3', 'en' => 'Floor 2, hall 3', 'ur' => 'دوسری منزل، راہداری 3'],
                'color' => '#8b3a9e',
                'staff' => ['ريم', 'ماجد'], // one in each room
                'waiting' => 11,
            ],
        ];

        foreach ($clinics as $letter => $data) {
            $clinic = Clinic::updateOrCreate(['letter' => $letter], Arr::only($data, ['name', 'location', 'color']));

            foreach ($data['staff'] as $index => $name) {
                $room = $index + 1;

                User::updateOrCreate(
                    ['email' => strtolower($letter).$room.'@hospital.test'], // a1@hospital.test is the eye clinic, room 1
                    ['name' => $name, 'password' => 'password', 'clinic_id' => $clinic->id, 'room' => $room],
                );
            }

            while ($clinic->tickets()->today()->count() < $data['waiting']) {
                $clinic->issueTicket();
            }
        }

        User::updateOrCreate(
            ['email' => 'manager@hospital.test'],
            ['name' => 'منى', 'password' => 'password', 'clinic_id' => null, 'room' => null],
        );

        $this->call(HistorySeeder::class);
    }
}
