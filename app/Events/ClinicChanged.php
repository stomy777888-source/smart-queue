<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Tells the open pages that something changed in a clinic: a new number, a call, a cancellation.
 *
 * It holds the clinic's id and nothing about any patient. Each page then asks the server
 * for its own new content, so it only sees what it may see.
 *
 * ShouldRescue: if the live server is down, the employee's work still goes on.
 */
class ClinicChanged implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable;

    public function __construct(public int $clinic) {}

    /**
     * Send it after the answer has gone back to the browser, and once per request,
     * even when "next" finishes one patient and calls another.
     */
    public static function announce(int $clinic): void
    {
        defer(fn () => self::dispatch($clinic), "clinic-{$clinic}-changed");
    }

    public function broadcastOn(): Channel
    {
        return new Channel('clinics');
    }

    public function broadcastAs(): string
    {
        return 'changed';
    }
}
