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
     * The name in one chosen language, for the waiting room screen that shows two.
     */
    public function nameIn(string $language): string
    {
        return json_decode($this->getRawOriginal('name'), true)[$language] ?? $this->name;
    }
}
