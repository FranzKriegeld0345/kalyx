<?php

declare(strict_types=1);

namespace App\Support;

use Psr\Http\Message\ServerRequestInterface;

final class Form
{
    /** One text field of a posted form; anything that is not valid text counts as empty. */
    public static function text(ServerRequestInterface $request, string $name): string
    {
        $body = $request->getParsedBody();
        $value = is_array($body) ? $body[$name] ?? '' : '';

        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return '';
        }

        // Keep line breaks and tabs, drop other control characters.
        return trim((string) preg_replace('/[^\P{Cc}\n\t]/u', '', str_replace(["\r\n", "\r"], "\n", $value)));
    }
}
