<?php

namespace Database\Seeders;

use App\Enums\TicketStatus;
use App\Models\Clinic;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sixty made-up days, so the statistics and the expected wait have something to show.
 *
 * It plays each day minute by minute: patients arrive, wait for an empty room, and leave.
 * The waits come out of that, they are not random numbers.
 */
class HistorySeeder extends Seeder
{
    /** Share of the day's patients who arrive in each hour */
    private const HOURS = [7 => 4, 8 => 10, 9 => 16, 10 => 19, 11 => 15, 12 => 7, 13 => 11, 14 => 9, 15 => 6, 16 => 3];

    /** Sunday is the busiest day. Friday and Saturday are the weekend. */
    private const WEEKDAYS = [0 => 1.25, 1 => 1.1, 2 => 1.0, 3 => 0.95, 4 => 0.75];

    /** letter => patients a day, minutes for one visit */
    private const CLINICS = ['A' => [70, 9], 'B' => [20, 17], 'C' => [36, 10], 'D' => [85, 8]];

    public function run(): void
    {
        if (Ticket::where('day', '<', today())->exists()) {
            return;
        }

        mt_srand(2026); // the same history every time

        foreach (self::CLINICS as $letter => [$patients, $visit]) {
            $clinic = Clinic::where('letter', $letter)->with('employees')->first();

            foreach (range(60, 1) as $daysAgo) {
                $day = CarbonImmutable::today()->subDays($daysAgo);

                if (isset(self::WEEKDAYS[$day->dayOfWeek])) {
                    $rows = $this->playDay($clinic, $day, (int) round($patients * self::WEEKDAYS[$day->dayOfWeek] * $this->around(1, 0.12)), $visit);
                    DB::table('tickets')->insert($rows);
                }
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function playDay(Clinic $clinic, CarbonImmutable $day, int $patients, int $visit): array
    {
        $arrivals = collect(range(1, $patients))->map(fn () => $day->setTime($this->hour(), mt_rand(0, 59), mt_rand(0, 59)))->sort()->values();
        $free = $clinic->employees->mapWithKeys(fn (User $employee) => [$employee->id => $day->setTime(7, 30)])->all(); // when each room is empty

        return $arrivals->map(function (CarbonImmutable $arrival, int $index) use ($clinic, $day, $visit, &$free) {
            asort($free);
            $employee = $clinic->employees->find(array_key_first($free));
            $called = $arrival->max($free[$employee->id])->addSeconds(mt_rand(10, 60));

            $ticket = [
                'code' => strtolower(Str::ulid()),
                'clinic_id' => $clinic->id,
                'day' => $day->toDateString(),
                'number' => $index + 1,
                'created_at' => $arrival,
                'updated_at' => $arrival,
            ];

            if (mt_rand(1, 100) <= 4) {
                return $ticket + ['status' => TicketStatus::Cancelled->value, 'called_by' => null, 'room' => null, 'called_at' => null, 'last_call_at' => null, 'finished_at' => null];
            }

            $came = mt_rand(1, 100) > 5;
            $finished = $called->addSeconds((int) (60 * ($came ? max(2, $this->around($visit, $visit * 0.35)) : 2)));
            $free[$employee->id] = $finished;

            return $ticket + [
                'status' => ($came ? TicketStatus::Done : TicketStatus::NoShow)->value,
                'called_by' => $employee->id,
                'room' => $employee->room,
                'called_at' => $called,
                'last_call_at' => $called,
                'finished_at' => $finished,
            ];
        })->all();
    }

    private function hour(): int
    {
        $pick = mt_rand(1, array_sum(self::HOURS));

        foreach (self::HOURS as $hour => $share) {
            if (($pick -= $share) <= 0) {
                return $hour;
            }
        }
    }

    /**
     * A number near the middle, as in a bell curve.
     */
    private function around(float $middle, float $spread): float
    {
        return $middle + $spread * sqrt(-2 * log(mt_rand(1, 10000) / 10000)) * cos(2 * M_PI * mt_rand(0, 10000) / 10000);
    }
}
