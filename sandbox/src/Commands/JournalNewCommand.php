<?php

declare(strict_types=1);

namespace App\Commands;

use Kalyx\Console\Attribute\Argument;
use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\CommandFailed;
use Kalyx\Console\Output;
use Kalyx\Console\Support\Files;
use Kalyx\Core\Paths;

/**
 * Starts a post file in content/posts. It reaches the site with the next `kalyx db:seed`.
 */
#[Command('journal:new', 'Start a new journal post in content/posts')]
final readonly class JournalNewCommand
{
    public function __construct(private Paths $paths)
    {
    }

    /**
     * @param list<string> $tag
     */
    public function __invoke(
        Output $output,
        #[Argument('The title of the post')] string $title,
        #[Option('URL name; made from the title when left out')] string $slug = '',
        #[Option('Publication time, e.g. "2026-12-24 09:00" (default: now)')] string $at = 'now',
        #[Option('A tag; repeat for more')] array $tag = [],
    ): void {
        $slug = $slug !== '' ? $slug : self::slug($title);

        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            throw new CommandFailed(sprintf('"%s" is not a usable slug: use a-z, 0-9 and dashes.', $slug));
        }

        try {
            $published = new \DateTimeImmutable($at);
        } catch (\Exception) {
            throw new CommandFailed(sprintf('"%s" is not a date.', $at));
        }

        $file = $this->paths->root('content/posts/' . $slug . '.php');

        if (is_file($file)) {
            throw new CommandFailed(sprintf('content/posts/%s.php already exists.', $slug));
        }

        // Tags keep their accents (#hibák), only case and spaces are evened out.
        $tags = array_values(array_filter(array_map(
            static fn (string $t): string => (string) preg_replace('/\s+/u', '-', mb_strtolower(trim($t))),
            $tag,
        )));

        Files::write($file, sprintf(<<<'PHP'
            <?php

            return [
                'title' => %s,
                'published' => %s,
                'tags' => %s,
                'excerpt' => '',
                'body' => <<<'HTML'
            <p></p>
            HTML,
            ];

            PHP, var_export($title, true), var_export($published->format('Y-m-d H:i'), true), '[' . implode(', ', array_map(static fn (string $t): string => var_export($t, true), $tags)) . ']'));

        $output->success(sprintf('Created content/posts/%s.php', $slug));
        $output->line('Write it, then run: kalyx db:seed');
    }

    /** "Egy API, három adatbázis" → egy-api-harom-adatbazis */
    public static function slug(string $text): string
    {
        $text = strtr(mb_strtolower($text), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ö' => 'o', 'ő' => 'o', 'ú' => 'u', 'ü' => 'u', 'ű' => 'u']);

        return trim((string) preg_replace('/[^a-z0-9]+/', '-', $text), '-');
    }
}
