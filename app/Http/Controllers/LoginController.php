<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('login', [
            // One-click accounts for trying the system. They never appear on a real site.
            'demo' => config('hospital.demo') ? User::with('clinic')->orderBy('email')->get() : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // One message for every mistake, so a stranger cannot learn which emails exist
        $wrong = __('staff.wrong_login');

        $account = $request->validate(
            ['email' => ['required', 'string'], 'password' => ['required', 'string']],
            ['required' => $wrong, 'string' => $wrong],
        );

        if (! Auth::attempt($account)) {
            return back()->withErrors(['email' => $wrong])->onlyInput('email');
        }

        $request->session()->regenerate(); // a new session id, so an old stolen one is useless

        return redirect()->intended($request->user()->homePage());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
