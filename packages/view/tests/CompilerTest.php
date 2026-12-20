<?php

declare(strict_types=1);

namespace Kalyx\View\Tests;

use Kalyx\View\Compiler;
use PHPUnit\Framework\TestCase;

final class CompilerTest extends TestCase
{
    private function compile(string $source): string
    {
        return new Compiler()->compile($source);
    }

    public function testEchoTagsAreEscaped(): void
    {
        self::assertSame('<p><?= $this->escape($title) ?></p>', $this->compile('<p><?= $title ?></p>'));
    }

    public function testTrailingSemicolonsAndWhitespaceAreHandled(): void
    {
        self::assertSame("<?= \$this->escape(\$a) \n?>x", $this->compile("<?= \$a; \n?>x"));
    }

    public function testPhpBlocksAreLeftAlone(): void
    {
        $source = '<?php echo $html ?><?php if ($a): ?>x<?php endif ?>';

        self::assertSame($source, $this->compile($source));
    }

    public function testCloseTagsInsideStringsDoNotEndTheExpression(): void
    {
        self::assertSame('<?= $this->escape("a ?> b") ?>', $this->compile('<?= "a ?> b" ?>'));
    }

    public function testLineCommentsCannotSwallowTheParenthesis(): void
    {
        $compiled = $this->compile("<?= \$a // note\n?>");

        self::assertSame("<?= \$this->escape(\$a) \n?>", $compiled);
    }

    public function testAnEchoAtTheEndOfTheFileIsClosed(): void
    {
        self::assertSame('<?= $this->escape($a);', $this->compile('<?= $a'));
    }

    public function testLineNumbersAreKept(): void
    {
        $source = "<h1><?= \$a ?></h1>\n<?= \$b\n  ?>\n<?php /* c */ ?>\n<?= \$c ?>\n";
        $compiled = new Compiler()->compile($source, '/screens/x.php');

        self::assertSame(substr_count($source, "\n"), substr_count($compiled, "\n"));
        self::assertStringStartsWith('<?php /* compiled from /screens/x.php */ ?><h1>', $compiled);
    }
}
