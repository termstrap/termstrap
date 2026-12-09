<?php

declare(strict_types=1);

namespace Termstrap\Tests;

use PHPUnit\Framework\TestCase;
use Termstrap\Renderer\CodeHighlighter;

final class CodeHighlighterCacheTest extends TestCase
{
    public function testHighlightCachesIdenticalInputs(): void
    {
        CodeHighlighter::clearCache();
        $code = '<?php echo "hello";';
        $first = CodeHighlighter::highlight($code, 'php');
        $second = CodeHighlighter::highlight($code, 'php');

        self::assertSame($first, $second);
        self::assertNotSame('', $first);
    }
}
