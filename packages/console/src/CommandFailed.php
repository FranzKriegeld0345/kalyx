<?php

declare(strict_types=1);

namespace Kalyx\Console;

/**
 * Throw from a command to stop it with an error message and exit code 1.
 */
final class CommandFailed extends \RuntimeException
{
}
