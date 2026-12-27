<?php

namespace App\Models;

use App\Casts\Translated;
use App\Enums\TicketStatus;
use App\Events\ClinicChanged;
use Database\Factories\ClinicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'letter', 'location', 'color', 'is_open'])]
class Clinic extends Model
{
    /** @use HasFactory<ClinicFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['name' => Translated::class, 'location' => Translated::class, 'is_open' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Opened or closed: the clinics page must know
        static::updated(fn (Clinic $clinic) => ClinicChanged::announce($clinic->id));
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Give the clinic's next number for today.
     */
    public function issueTicket(): Ticket
    {
        return DB::transaction(function () {
            // Lock the clinic's row first. When two patients press at the same moment,
            // the second one waits here, so they never get the same number.
            self::whereKey($this->id)->lockForUpdate()->first();

            $last = $this->tickets()->today()->max('number');

            return $this->tickets()->create(['day' => today(), 'number' => $last + 1]);
        });
    }

    /**
     * Finish the employee's patient, then call the next one.
     *
     * $onPage is the number the employee was looking at when they pressed the button.
     */
    public function callNext(User $employee, ?string $onPage): void
    {
        DB::transaction(function () use ($employee, $onPage) {
            // The same lock as above, so two rooms never call the same patient
            self::whereKey($this->id)->lockForUpdate()->first();

            $current = $employee->currentTicket()->first();

            // A double click sends the old number again. Without this check it would skip a patient.
            if ($current?->code !== $onPage) {
                return;
            }

            $current?->finish(TicketStatus::Done);

            $this->tickets()->today()->waiting()->orderBy('number')->lockForUpdate()->first()?->call($employee);
        });
    }

    /**
     * The expected wait in minutes for someone with this many people before them, rounded up to 5.
     * Zero means less than 5 minutes. Null means that the clinic has too few visits to learn from.
     */
    public function expectedWait(int $ahead): ?int
    {
        $visit = $this->visitMinutes();

        if ($visit === null) {
            return null;
        }

        $rooms = $this->workingRooms();
        $busy = $this->tickets()->today()->where('status', TicketStatus::Called)->count();
        $free = max(0, $rooms - $busy);

        // An empty room takes the first people at once. After that, the rooms together
        // call one patient every (visit / rooms) minutes.
        $minutes = max(0, $ahead + 1 - $free) * $visit / $rooms;

        return $minutes < 5 ? 0 : (int) ceil($minutes / 5) * 5;
    }

    /**
     * How long a visit takes, learned from the last 20.
     *
     * It is the median, not the average: one employee who forgets to press "next" for an hour
     * would spoil an average. Visits under a minute are left out, because they are usually a wrong press.
     */
    private function visitMinutes(): ?float
    {
        return Cache::remember("clinic-{$this->id}-visit", now()->addMinute(), function () {
            $visits = $this->tickets()
                ->where('status', TicketStatus::Done)
                ->whereRaw('TIMESTAMPDIFF(SECOND, called_at, finished_at) >= 60')
                ->latest('finished_at')
                ->limit(20)
                ->get(['called_at', 'finished_at'])
                ->map(fn (Ticket $ticket) => $ticket->called_at->diffInMinutes($ticket->finished_at));

            return $visits->count() < 5 ? null : $visits->median();
        });
    }

    /**
     * The rooms that called someone in the last hour. Before the first call of the day, every room counts.
     */
    private function workingRooms(): int
    {
        $rooms = $this->tickets()->today()->where('last_call_at', '>=', now()->subHour())->distinct()->count('room');

        return max(1, $rooms ?: $this->employees()->distinct()->count('room'));
    }

    /**
     * The name in one chosen language, for the waiting room screen that shows two.
     */
    public function nameIn(string $language): string
    {
        return json_decode($this->getRawOriginal('name'), true)[$language] ?? $this->name;
    }
}
