<?php

declare(strict_types=1);

namespace Termstrap\Tests;

use PHPUnit\Framework\TestCase;
use Termstrap\Termstrap;
use Termstrap\Util;

final class MarginCollapseTest extends TestCase
{
    public function testAdjacentBlockMarginsCollapse(): void
    {
        $html = '<p style="margin-bottom: 2;">First</p><pre style="margin-top: 2;">Second</pre>';
        $out = Util::stripAnsi(Termstrap::toAnsi($html, ['width' => 40, 'theme' => 'none']));
        $lines = explode("\n", $out);

        // First line has "First", then collapsed margin of 2 blank lines (not 4).
        $firstIdx = array_search('First', array_map('trim', $lines), true);
        self::assertIsInt($firstIdx);

        $blankCount = 0;
        for ($i = $firstIdx + 1; $i < count($lines); $i++) {
            if (trim($lines[$i]) === '') {
                $blankCount++;
            } else {
                break;
            }
        }
        self::assertSame(2, $blankCount);
    }
}
