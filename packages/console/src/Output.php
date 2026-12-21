<?php

declare(strict_types=1);

namespace Kalyx\Console;

use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * What a command writes to. Text is printed as given: angle brackets are never read as
 * formatting tags, so a value like "<script>" is safe to print.
 */
final readonly class Output
{
    public function __construct(private SymfonyStyle $io)
    {
    }

    public function line(string $text = ''): void
    {
        $this->io->writeln(OutputFormatter::escape($text));
    }

    public function title(string $text): void
    {
        $this->io->title(OutputFormatter::escape($text));
    }

    public function info(string $text): void
    {
        $this->io->writeln('<info>' . OutputFormatter::escape($text) . '</info>');
    }

    public function success(string $text): void
    {
        // Symfony's message blocks escape their text themselves.
        $this->io->success($text);
    }

    public function warning(string $text): void
    {
        // Symfony's message blocks escape their text themselves.
        $this->io->warning($text);
    }

    public function error(string $text): void
    {
        // Symfony's message blocks escape their text themselves.
        $this->io->error($text);
    }

    /**
     * @param list<string> $headers
     * @param list<list<scalar|null>> $rows
     */
    public function table(array $headers, array $rows): void
    {
        $escape = static fn (mixed $value): string => OutputFormatter::escape(is_scalar($value) ? (string) $value : '');

        $this->io->table(
            array_map($escape, $headers),
            array_map(static fn (array $row): array => array_map($escape, $row), $rows),
        );
    }

    /** Pretty JSON, written raw so scripts can parse it. */
    public function json(mixed $data): void
    {
        $this->io->writeln(
            json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            OutputInterface::OUTPUT_RAW,
        );
    }

    /** Ask for a line of text. Fails when there is nobody to answer (a script, cron). */
    public function ask(string $question): string
    {
        return $this->answer($question, hidden: false);
    }

    /** Ask for a password or other secret: the typed text is not shown. */
    public function secret(string $question): string
    {
        return $this->answer($question, hidden: true);
    }

    public function isVerbose(): bool
    {
        return $this->io->isVerbose();
    }

    private function answer(string $question, bool $hidden): string
    {
        $text = OutputFormatter::escape($question);

        try {
            $answer = $hidden ? $this->io->askHidden($text) : $this->io->ask($text);
        } catch (MissingInputException) {
            $answer = null;
        }

        return is_string($answer) && $answer !== '' ? $answer : throw new CommandFailed(sprintf('No answer to "%s".', $question));
    }
}
