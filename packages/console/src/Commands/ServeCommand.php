<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\CommandFailed;
use Kalyx\Console\Output;
use Kalyx\Core\Paths;

#[Command('serve', 'Run the site with PHP\'s built-in server, for development only')]
final readonly class ServeCommand
{
    public function __construct(private Paths $paths)
    {
    }

    public function __invoke(
        Output $output,
        #[Option('Address to listen on')] string $host = '127.0.0.1',
        #[Option('Port to listen on', 'p')] int $port = 8080,
    ): int {
        if ($port < 1 || $port > 65535) {
            throw new CommandFailed('--port must be between 1 and 65535.');
        }

        $output->info(sprintf('Kalyx is running at http://%s:%d (Ctrl+C to stop)', $host, $port));

        $process = proc_open(
            [PHP_BINARY, '-S', $host . ':' . $port, '-t', $this->paths->public(), dirname(__DIR__, 2) . '/resources/router.php'],
            [STDIN, STDOUT, STDERR],
            $pipes,
        );

        return is_resource($process) ? proc_close($process) : 1;
    }
}
