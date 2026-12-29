<?php

return [
    // Addresses of a proxy or CDN in front of the site, separated by commas. Without them,
    // every visitor behind the proxy shares one booking limit. Use * only if nothing can
    // reach the server except through the proxy.
    'proxies' => env('TRUSTED_PROXIES'),
];
