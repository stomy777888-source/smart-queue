<?php

namespace App\Models;

use App\Casts\Translated;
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
}
