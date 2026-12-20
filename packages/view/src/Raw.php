<?php

declare(strict_types=1);

namespace Kalyx\View;

/**
 * HTML that is printed as it is. Only ever made by a visible call: $raw(...) in a template,
 * or a helper that builds safe HTML itself (sections, components, json()).
 */
final readonly class Raw implements \Stringable
{
    public function __construct(public string $html)
    {
    }

    public function __toString(): string
    {
        return $this->html;
    }
}
