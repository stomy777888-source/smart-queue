<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs before every page: shows it in the language the patient chose,
 * or in the language of their phone if they did not choose one.
 */
class SetLanguage
{
    public function handle(Request $request, Closure $next): Response
    {
        $languages = $request->is('login', 'desk', 'statistics', 'demo')
            ? config('hospital.staff_languages')
            : array_keys(config('hospital.languages'));
        $chosen = $request->cookie('language');

        if (! in_array($chosen, $languages, true)) {
            // The first one is the answer when the phone uses a language we do not have
            $chosen = $request->getPreferredLanguage(['en', ...$languages]);
        }

        app()->setLocale($chosen);

        return $next($request);
    }
}
