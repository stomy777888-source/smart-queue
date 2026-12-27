<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Support\PhoneAddress;
use App\Support\QrCode;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosterController extends Controller
{
    /**
     * The QR code to print and hang at the entrance.
     */
    public function __invoke(Request $request): View
    {
        $url = PhoneAddress::for($request);

        return view('poster', [
            'url' => $url,
            'qr' => QrCode::svg($url),
            'colors' => Clinic::orderBy('letter')->pluck('color'),
        ]);
    }
}
