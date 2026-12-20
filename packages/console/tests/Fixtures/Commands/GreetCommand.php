<?php

declare(strict_types=1);

namespace Kalyx\Console\Tests\Fixtures\Commands;

use Kalyx\Console\Attribute\Argument;
use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Output;
use Kalyx\Core\Config\Config;

#[Command('greet', 'Say hello', aliases: ['hi'])]
final readonly class GreetCommand
{
    public function __construct(private Config $config)
    {
    }

    /**
     * @param list<string> $tags
     */
    public function __invoke(
        Output $output,
        #[Argument('Who to greet')] string $name,
        #[Option('How many times', 't')] int $times = 1,
        #[Option('Shout')] bool $loud = false,
        float $ratio = 1.5,
        array $tags = [],
        string $greetingWord = 'Hello',
    ): int {
        for ($i = 0; $i < $times; $i++) {
            $line = sprintf('%s, %s! (%s)', $greetingWord, $name, $this->config->string('app.name'));
            $output->line($loud ? strtoupper($line) : $line);
        }

        $output->line(sprintf('ratio=%s tags=%s', $ratio, implode(',', $tags)));

        return $name === 'nobody' ? 3 : 0;
    }
}
