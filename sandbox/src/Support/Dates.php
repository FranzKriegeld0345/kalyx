<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Hungarian date formats, without depending on the intl extension.
 */
final class Dates
{
    private const array MONTHS = [
        1 => 'január', 'február', 'március', 'április', 'május', 'június',
        'július', 'augusztus', 'szeptember', 'október', 'november', 'december',
    ];

    /** 2026. december 20. */
    public static function long(\DateTimeInterface $date): string
    {
        return sprintf('%d. %s %d.', (int) $date->format('Y'), self::MONTHS[(int) $date->format('n')], (int) $date->format('j'));
    }
}
