<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClinicController extends Controller
{
    /**
     * The first page: every clinic and how many are waiting.
     */
    public function index(Request $request): View
    {
        $clinics = Clinic::withCount(['tickets as waiting_count' => fn ($tickets) => $tickets->today()->waiting()])
            ->orderBy('letter')
            ->get();

        // Numbers this phone already has, so the patient goes back to them instead of taking new ones
        $mine = Ticket::with('clinic')
            ->whereIn('code', $request->session()->get('tickets', []))
            ->today()
            ->waiting()
            ->get()
            ->keyBy('clinic_id');

        return view('clinics.index', ['clinics' => $clinics, 'mine' => $mine]);
    }
}
