<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Clinic;
use App\Models\Ticket;
use App\Support\PhoneAddress;
use App\Support\QrCode;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScreenController extends Controller
{
    /**
     * The waiting room TV: the newest call in large, and every clinic beside it.
     */
    public function __invoke(Request $request): View
    {
        return view('screen', [
            'calls' => Ticket::with('clinic')
                ->today()
                ->where('status', TicketStatus::Called)
                ->orderByDesc('last_call_at')
                ->orderByDesc('id')
                ->get(),
            'clinics' => Clinic::orderBy('letter')->get(),
            'qr' => QrCode::svg(PhoneAddress::for($request)),
        ]);
    }
}
