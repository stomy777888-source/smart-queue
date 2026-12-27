<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Support\PhoneAddress;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PosterController extends Controller
{
    /**
     * The QR code to print and hang at the entrance.
     */
    public function __invoke(Request $request): View
    {
        $url = PhoneAddress::for($request);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(400, 0), new SvgImageBackEnd)))->writeString($url);

        return view('poster', [
            'url' => $url,
            'qr' => Str::after($svg, '?>'), // the page needs the drawing without the XML line above it
            'colors' => Clinic::orderBy('letter')->pluck('color'),
        ]);
    }
}
