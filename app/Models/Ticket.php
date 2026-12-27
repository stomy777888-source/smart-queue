<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['day', 'number', 'status'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, HasUlids;

    protected $attributes = ['status' => TicketStatus::Waiting->value];

    protected function casts(): array
    {
        return ['day' => 'date', 'status' => TicketStatus::class];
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

    /**
     * How many patients are before this one.
     */
    public function aheadCount(): int
    {
        return $this->clinic->tickets()->today()->waiting()->where('number', '<', $this->number)->count();
    }

    public function cancel(): void
    {
        $this->update(['status' => TicketStatus::Cancelled]);
    }
}
