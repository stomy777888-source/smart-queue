<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Waiting = 'waiting';
    case Called = 'called';       // with an employee now
    case Done = 'done';
    case NoShow = 'no_show';      // called, but did not come
    case Cancelled = 'cancelled'; // the patient gave the number back
}
