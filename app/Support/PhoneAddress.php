<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The address a phone can open.
 *
 * "localhost" means "this computer", so it does not work from a phone.
 * Here it is replaced with the computer's address on the Wi-Fi, such as 192.168.1.20.
 */
class PhoneAddress
{
    public static function for(Request $request): string
    {
        $host = $request->getHost();

        if (! in_array($host, ['localhost', '127.0.0.1'], true)) {
            return $request->root();
        }

        return str_replace($host, self::onTheNetwork(), $request->root());
    }

    private static function onTheNetwork(): string
    {
        // This sends nothing. It only makes the system pick the network card it would use.
        $socket = @stream_socket_client('udp://8.8.8.8:53');
        $address = $socket ? stream_socket_get_name($socket, false) : false;

        return $address ? Str::before($address, ':') : gethostbyname(gethostname());
    }
}
