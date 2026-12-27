<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;

class QrCode
{
    /**
     * The QR code of a link, as an SVG drawing that goes straight into a page.
     */
    public static function svg(string $url): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(400, 0), new SvgImageBackEnd)))->writeString($url);

        return Str::after($svg, '?>'); // without the XML line above the drawing
    }
}
