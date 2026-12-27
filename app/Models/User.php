<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * An employee who calls patients to one room of one clinic,
 * or a manager, who has no clinic and sees the statistics of all of them.
 */
#[Fillable(['name', 'email', 'password', 'clinic_id', 'room'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function isManager(): bool
    {
        return $this->clinic_id === null;
    }

    /**
     * The first page after signing in.
     */
    public function homePage(): string
    {
        return route($this->isManager() ? 'statistics' : 'desk');
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * The patient who is with this employee now.
     */
    public function currentTicket(): HasOne
    {
        return $this->hasOne(Ticket::class, 'called_by')->today()->where('status', TicketStatus::Called);
    }
}
