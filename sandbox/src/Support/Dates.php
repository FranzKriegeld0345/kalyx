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

    /** "2026-12" → 2026. december */
    public static function month(string $yearMonth): string
    {
        [$year, $month] = array_map(intval(...), explode('-', $yearMonth) + [1 => '1']);

        return sprintf('%d. %s', $year, self::MONTHS[max(1, min(12, $month))]);
    }
}
