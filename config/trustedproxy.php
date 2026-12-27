<?php

// Online, a server in front of the site adds HTTPS and passes the visitor's address on.
// Laravel believes what it says only when it is named here. "*" is right when visitors
// cannot reach the site except through that server. On your computer there is none.
return [

    'proxies' => env('TRUSTED_PROXIES'),

];
