<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of IP addresses or CIDR ranges allowed to supply
    | forwarded client headers (e.g. local Caddy proxy + Cloudflare IP ranges).
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
