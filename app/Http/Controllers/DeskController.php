<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The employee's page. Every action uses the employee's own clinic and patient,
 * so nobody can touch another clinic by changing a link.
 */
class DeskController extends Controller
{
    public function show(Request $request): View
    {
        $employee = $request->user();
        $tickets = $employee->clinic->tickets()->today();

        return view('desk', [
            'employee' => $employee,
            'clinic' => $employee->clinic,
            'current' => $employee->currentTicket()->first(),
            'waiting' => (clone $tickets)->waiting()->orderBy('number')->get(),
            'done' => (clone $tickets)->where('status', TicketStatus::Done)->count(),
        ]);
    }

    public function next(Request $request): RedirectResponse
    {
        $request->user()->clinic->callNext($request->user(), $request->input('current'));

        return to_route('desk');
    }

    public function again(Request $request): RedirectResponse
    {
        $this->patientOnPage($request)?->callAgain();

        return to_route('desk');
    }

    public function noShow(Request $request): RedirectResponse
    {
        $this->patientOnPage($request)?->finish(TicketStatus::NoShow);

        return to_route('desk');
    }

    /**
     * Stop or start giving new numbers. Patients who are already waiting keep theirs.
     */
    public function toggle(Request $request): RedirectResponse
    {
        $request->user()->clinic->update(['is_open' => $request->boolean('open')]);

        return to_route('desk');
    }

    /**
     * The patient shown on the page, if they are still with this employee.
     * A tab left open from before must not act on the patient after them.
     */
    private function patientOnPage(Request $request): ?Ticket
    {
        return $request->user()->currentTicket()->where('code', $request->input('current'))->first();
    }
}
