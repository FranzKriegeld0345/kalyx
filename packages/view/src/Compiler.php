<?php

declare(strict_types=1);

namespace Kalyx\View;

/**
 * The one change made to a template before it runs: every `<?= expr ?>` becomes
 * `<?= $this->escape(expr) ?>`. Nothing else is touched, so a template stays plain PHP that
 * every editor understands, and every line keeps its number for error messages.
 *
 * `<?php echo … ?>` is not changed: it prints raw. Use `<?= ?>` for output.
 */
final class Compiler
{
    public function compile(string $source, string $origin = ''): string
    {
        $output = $origin === '' ? '' : '<?php /* compiled from ' . str_replace('*/', '*\/', $origin) . ' */ ?>';
        $expression = null;

        foreach (token_get_all($source) as $token) {
            [$id, $text] = is_array($token) ? [$token[0], $token[1]] : [null, $token];

            if ($expression === null) {
                $output .= $text;

                if ($id === T_OPEN_TAG_WITH_ECHO) {
                    $expression = '';
                }

                continue;
            }

            if ($id === T_CLOSE_TAG) {
                $output .= self::close($expression) . $text;
                $expression = null;
                continue;
            }

            if ($id === T_COMMENT || $id === T_DOC_COMMENT) {
                // A `// comment` would swallow the closing parenthesis; keep only its line breaks.
                $text = str_repeat("\n", substr_count($text, "\n"));
            }

            $expression .= $text;
        }

        if ($expression !== null) {
            $output .= self::close($expression) . ';';
        }

        return $output;
    }

    private static function close(string $expression): string
    {
        $inner = ltrim($expression);
        $lead = substr($expression, 0, strlen($expression) - strlen($inner));
        $expression = $inner;
        $trimmed = rtrim($expression);
        $tail = substr($expression, strlen($trimmed));

        if (str_ends_with($trimmed, ';')) {
            $trimmed = rtrim(substr($trimmed, 0, -1));
        }

        return $lead . '$this->escape(' . $trimmed . ')' . $tail;
    }
}
