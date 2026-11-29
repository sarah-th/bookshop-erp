<?php

/*
| Public website contact details (home page "Contact us" section).
| Each one can be overridden in .env. A detail left empty is hidden on the page.
*/

return [
    'email' => env('SITE_EMAIL', 'info@futurebookcenter.com'),
    'phone' => env('SITE_PHONE', '+20 123 456 7890'),
    'address' => env('SITE_ADDRESS'),
];
