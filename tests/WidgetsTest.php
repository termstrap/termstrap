<?php

declare(strict_types=1);

namespace Termstrap\Tests;

use PHPUnit\Framework\TestCase;
use Termstrap\Bridge\Symfony\Widget\DiffViewer;
use Termstrap\Bridge\Symfony\Widget\ProgressBar;
use Termstrap\Util;

final class WidgetsTest extends TestCase
{
    public function testDiffViewerRendersHunksAndAdditions(): void
    {
        $diff = "@@ -1,2 +1,2 @@\n-old\n+new\n context";
        $out = DiffViewer::render($diff, width: 60);
        $plain = Util::stripAnsi($out);

        self::assertStringContainsString('@@ -1,2 +1,2 @@', $plain);
        self::assertStringContainsString('-old', $plain);
        self::assertStringContainsString('+new', $plain);
        self::assertStringContainsString('context', $plain);
    }

    public function testProgressBarRendersPercentageAndLabel(): void
    {
        $out = ProgressBar::render(0.5, width: 10, label: 'Deploy');
        $plain = Util::stripAnsi($out);

        self::assertStringContainsString('Deploy', $plain);
        self::assertStringContainsString('50%', $plain);
        self::assertStringContainsString('█████░░░░░', $plain);
    }

    public function testDiffViewerTruncatesByVisibleWidthAndPreservesLineNumbersOnOffset(): void
    {
        $diff = "@@ -10,2 +20,2 @@\n-old line\n+this is a very long added line that should be truncated cleanly at sixty columns\n";
        $out = DiffViewer::render($diff, width: 60, offset: 2, limit: 1);
        $lines = explode("\n", $out);

        self::assertCount(1, $lines);
        self::assertSame(60, \Termstrap\Renderer\Ansi::width($lines[0]));
        self::assertStringEndsWith("\x1b[0m", $lines[0]);
        self::assertStringContainsString('20 │', Util::stripAnsi($lines[0]));
    }
}
