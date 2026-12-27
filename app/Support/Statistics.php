<?php

namespace App\Support;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The numbers on the manager's page: a few days, up to and including one day.
 * MySQL does the counting, so the page stays fast with a lot of tickets.
 */
class Statistics
{
    private const MINUTES_WAITED = 'AVG(TIMESTAMPDIFF(SECOND, created_at, called_at)) / 60';

    public function __construct(
        private int $days,
        private CarbonImmutable $until,
    ) {}

    /**
     * The same number of days, just before these ones. For "better or worse than before".
     */
    public function before(): self
    {
        return new self($this->days, $this->until->subDays($this->days));
    }

    public function averageWait(): ?float
    {
        return $this->called()->selectRaw(self::MINUTES_WAITED.' AS minutes')->value('minutes');
    }

    /**
     * How the numbers ended: status => count. People who are still waiting are not counted.
     *
     * @return Collection<string, int>
     */
    public function endings(): Collection
    {
        $counts = $this->tickets()->toBase()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return collect([TicketStatus::Done, TicketStatus::NoShow, TicketStatus::Cancelled])
            ->mapWithKeys(fn (TicketStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]);
    }

    /**
     * The average wait in each clinic, in minutes: clinic id => minutes.
     *
     * @return Collection<int, float>
     */
    public function waitByClinic(): Collection
    {
        return $this->called()->toBase()
            ->selectRaw('clinic_id, '.self::MINUTES_WAITED.' AS minutes')
            ->groupBy('clinic_id')
            ->pluck('minutes', 'clinic_id')
            ->map(fn ($minutes) => (float) $minutes);
    }

    /**
     * How many patients arrive in one hour of a usual day: weekday (0 is Sunday) => hour => patients.
     *
     * @return Collection<int, Collection<int, float>>
     */
    public function arrivals(): Collection
    {
        // Four Sundays in the period: divide by four, or a longer period would look busier
        $days = $this->tickets()->toBase()
            ->selectRaw('DAYOFWEEK(day) - 1 AS weekday, COUNT(DISTINCT day) AS days')
            ->groupBy('weekday')
            ->pluck('days', 'weekday');

        return $this->tickets()->toBase()
            ->selectRaw('DAYOFWEEK(day) - 1 AS weekday, HOUR(created_at) AS hour, COUNT(*) AS patients')
            ->groupBy('weekday', 'hour')
            ->orderBy('weekday')
            ->orderBy('hour')
            ->get()
            ->groupBy('weekday')
            ->map(fn (Collection $hours, int $weekday) => $hours->mapWithKeys(
                fn (object $row) => [$row->hour => $row->patients / $days[$weekday]],
            ));
    }

    private function tickets(): Builder
    {
        return Ticket::query()->whereBetween('day', [
            $this->until->subDays($this->days - 1)->toDateString(),
            $this->until->toDateString(),
        ]);
    }

    private function called(): Builder
    {
        return $this->tickets()->whereNotNull('called_at');
    }
}
