<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\Ticket;
use App\Models\User;
use App\Support\PhoneAddress;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * One page for visitors: a patient's phone, an employee's page and the waiting room screen, side by side.
 * They are the real pages, in three frames.
 */
class DemoController extends Controller
{
    /** The demo starts in this clinic. It has one room, so only the visitor calls its patients. */
    private const CLINIC = 'B';

    public function __construct()
    {
        abort_unless(config('hospital.demo'), 404); // never on a real hospital's site
    }

    public function show(Request $request): View
    {
        return view('demo', [
            // One employee from each clinic, then the manager
            'employees' => User::with('clinic')->where('room', 1)->orWhereNull('room')->orderBy('email')->get(),
            'qr' => QrCode::svg(PhoneAddress::for($request)),
        ]);
    }

    /**
     * Take a number for the phone, with somebody before it.
     */
    public function start(Request $request): RedirectResponse
    {
        $clinic = Clinic::where('letter', self::CLINIC)->firstOrFail();
        $clinic->update(['is_open' => true]); // an earlier visitor may have closed it

        [$mine, $others] = $clinic->tickets()->today()->waiting()->orderBy('number')->get()
            ->partition(fn (Ticket $ticket) => $ticket->code === $request->session()->get("tickets.{$clinic->id}"));

        // Earlier visitors left with their numbers. Keep one of them, to stand before this visitor.
        $mine->each->cancel();
        $others->slice(0, -1)->where('created_at', '<', now()->subMinutes(5))->each->cancel();

        if ($others->isEmpty()) {
            $clinic->issueTicket();
        }

        $ticket = $clinic->issueTicket();
        $request->session()->put("tickets.{$clinic->id}", $ticket->code);

        return to_route('tickets.show', $ticket);
    }

    /**
     * Move to another employee's page, without signing out and in.
     */
    public function employee(Request $request): RedirectResponse
    {
        $employee = User::findOrFail($request->integer('employee'));

        // Only the demo accounts, whose password everybody knows
        abort_unless(Hash::check('password', $employee->password), 403);

        // Auth::login() gives the session a new id, but the phone beside it is still using this one
        $request->session()->put(Auth::guard()->getName(), $employee->id);

        return redirect($employee->homePage());
    }
}
