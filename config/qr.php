<?php

return [
    /*
    |--------------------------------------------------------------------------
    | QR Token URL Pattern
    |--------------------------------------------------------------------------
    | When set, the QR code encodes a full URL containing the opaque token.
    | If null or empty, the QR code encodes only the opaque token itself.
    | Example: 'https://asistencia.institucion.edu.pe/q/{token}'
    */
    'url_pattern' => env('QR_URL_PATTERN', null),

    /*
    |--------------------------------------------------------------------------
    | Default QR Code Rendering Options
    |--------------------------------------------------------------------------
    */
    'size' => (int) env('QR_CODE_SIZE', 300),
    'margin' => (int) env('QR_CODE_MARGIN', 10),

    /*
    |--------------------------------------------------------------------------
    | Expiration Policy
    |--------------------------------------------------------------------------
    | Expiration in days from issuance date. Null means tokens do not expire.
    */
    'expires_in_days' => env('QR_EXPIRES_IN_DAYS', null),

    /*
    |--------------------------------------------------------------------------
    | Institutional Card Details
    |--------------------------------------------------------------------------
    */
    'institution_name' => env('INSTITUTION_NAME', 'I.E. SAN JUAN BAUTISTA'),
    'institution_short_name' => env('INSTITUTION_SHORT_NAME', 'SAN JUAN BAUTISTA'),
    'institution_code' => env('INSTITUTION_CODE', '0345678'),
    'institution_logo' => env('INSTITUTION_LOGO', null),
];
