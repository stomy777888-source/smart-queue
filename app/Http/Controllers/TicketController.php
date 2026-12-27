<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    /**
     * Take a number.
     */
    public function store(Request $request, Clinic $clinic): RedirectResponse
    {
        $ticket = $this->ticketOnThisPhone($request, $clinic);

        if (! $ticket) {
            if (! $clinic->is_open) {
                return to_route('home')->with('notice', __('ui.closed_notice', ['clinic' => $clinic->name]));
            }

            $ticket = $clinic->issueTicket();
            $request->session()->put("tickets.{$clinic->id}", $ticket->code);
        }

        return to_route('tickets.show', $ticket);
    }

    /**
     * The patient's page: the number and how many are before it.
     */
    public function show(Ticket $ticket): View
    {
        return view('tickets.show', ['ticket' => $ticket, 'ahead' => $ticket->aheadCount()]);
    }

    /**
     * Give the number back. The row stays in the table, only its status changes.
     */
    public function destroy(Ticket $ticket): RedirectResponse
    {
        if (! $ticket->cancel()) {
            return to_route('tickets.show', $ticket); // called or finished already: show what happened
        }

        return to_route('home')->with('notice', __('ui.cancelled_notice', ['number' => $ticket->label]));
    }

    /**
     * One phone holds one number in each clinic.
     */
    private function ticketOnThisPhone(Request $request, Clinic $clinic): ?Ticket
    {
        return $clinic->tickets()
            ->where('code', $request->session()->get("tickets.{$clinic->id}"))
            ->active()
            ->first();
    }
}
