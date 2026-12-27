<?php

namespace App\Models;

use App\Enums\TicketStatus;
use App\Events\ClinicChanged;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['day', 'number', 'status', 'called_by', 'room', 'called_at', 'last_call_at', 'finished_at'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, HasUlids;

    protected $attributes = ['status' => TicketStatus::Waiting->value];

    protected static function booted(): void
    {
        // A new number, a call, a finished visit: the open pages must know
        static::saved(fn (Ticket $ticket) => ClinicChanged::announce($ticket->clinic_id));
    }

    protected function casts(): array
    {
        return [
            'day' => 'date',
            'status' => TicketStatus::class,
            'called_at' => 'datetime',
            'last_call_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * The link holds a long random code, not the id,
     * so nobody can open another patient's ticket by guessing.
     */
    public function uniqueIds(): array
    {
        return ['code'];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    #[Scope]
    protected function today(Builder $query): void
    {
        $query->where('day', today()->toDateString());
    }

    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('status', TicketStatus::Waiting);
    }

    /**
     * Still needed today: waiting, or with an employee now.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->today()->whereIn('status', [TicketStatus::Waiting, TicketStatus::Called]);
    }

    /**
     * The number as the patient sees it: A007
     */
    protected function label(): Attribute
    {
        return Attribute::get(fn () => $this->clinic->letter.sprintf('%03d', $this->number));
    }

    public function isWaiting(): bool
    {
        return $this->status === TicketStatus::Waiting && $this->day->isToday();
    }

    public function isCalled(): bool
    {
        return $this->status === TicketStatus::Called && $this->day->isToday();
    }

    /**
     * How many patients are before this one.
     */
    public function aheadCount(): int
    {
        return $this->clinic->tickets()->today()->waiting()->where('number', '<', $this->number)->count();
    }

    public function call(User $employee): void
    {
        $this->update([
            'status' => TicketStatus::Called,
            'called_by' => $employee->id,
            'room' => $employee->room,
            'called_at' => now(),
            'last_call_at' => now(),
        ]);
    }

    public function callAgain(): void
    {
        $this->update(['last_call_at' => now()]);
    }

    public function finish(TicketStatus $result): void
    {
        $this->update(['status' => $result, 'finished_at' => now()]);
    }

    /**
     * Give the number back. False when the clinic called it a moment before.
     */
    public function cancel(): bool
    {
        $cancelled = self::whereKey($this->id)->waiting()->update(['status' => TicketStatus::Cancelled]) === 1;

        if ($cancelled) {
            ClinicChanged::announce($this->clinic_id);
        }

        return $cancelled;
    }
}
