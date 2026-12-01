<?php

namespace App\Support;

/**
 * Recognises visitors who were asked to register or log in because they
 * tried to book, from the page Laravel remembered for them.
 */
class BookingIntent
{
    /**
     * Whether the remembered URL is the booking form. Only the path is
     * compared, so a proxy's http/https mismatch or a query string is fine.
     */
    public static function matches(?string $intendedUrl): bool
    {
        return $intendedUrl !== null
            && parse_url($intendedUrl, PHP_URL_PATH) === parse_url(route('bookings.create'), PHP_URL_PATH);
    }
}
