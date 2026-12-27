<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class LanguageController extends Controller
{
    /**
     * Remember the chosen language on this phone for a year, then go back to the same page.
     */
    public function __invoke(string $language): RedirectResponse
    {
        abort_unless(array_key_exists($language, config('hospital.languages')), 404);

        return back(fallback: route('home'))->withCookie(cookie('language', $language, 60 * 24 * 365));
    }
}
