<?php

declare(strict_types=1);

namespace Termstrap\Tests;

use PHPUnit\Framework\TestCase;
use Termstrap\Termstrap;
use Termstrap\Util;

final class HeightTest extends TestCase
{
    public function testExplicitHeightWithoutBackgroundOrBorder(): void
    {
        $html = '<div style="height: 4;">Hello</div><div>After</div>';
        $plain = Util::stripAnsi(Termstrap::toAnsi($html, ['width' => 40, 'theme' => 'none']));
        $lines = explode("\n", $plain);

        $this->assertCount(5, $lines);
        $this->assertSame('Hello', trim($lines[0]));
        $this->assertSame('After', trim($lines[4]));
    }

    public function testExplicitHeightWithBorder(): void
    {
        $html = '<div class="border" style="height: 5;">Card</div>';
        $plain = Util::stripAnsi(Termstrap::toAnsi($html, ['width' => 20, 'theme' => 'none']));
        $lines = explode("\n", $plain);

        $this->assertCount(5, $lines);
        $this->assertStringStartsWith('┌', $lines[0]);
        $this->assertStringStartsWith('└', $lines[4]);
    }

    public function testMinHeightExpandsShortContentAndPreservesTallerContent(): void
    {
        $shortHtml = '<div class="border" style="min-height: 5;">Short</div>';
        $shortLines = explode("\n", Util::stripAnsi(Termstrap::toAnsi($shortHtml, ['width' => 20, 'theme' => 'none'])));
        $this->assertCount(5, $shortLines);

        $tallHtml = '<div class="border" style="min-height: 4;">Line 1<br>Line 2<br>Line 3<br>Line 4</div>';
        $tallLines = explode("\n", Util::stripAnsi(Termstrap::toAnsi($tallHtml, ['width' => 20, 'theme' => 'none'])));
        $this->assertGreaterThanOrEqual(6, count($tallLines));
    }

    public function testH100AlignsNestedCardsInRowWithoutBackground(): void
    {
        $html = '<div class="row" style="gap: 1;">
            <div class="col-6">
                <div class="border h-100">Line 1<br>Line 2<br>Line 3</div>
            </div>
            <div class="col-6">
                <div class="border h-100">Short</div>
            </div>
        </div>';

        $plain = Util::stripAnsi(Termstrap::toAnsi($html, ['width' => 60, 'theme' => 'none']));
        $lines = explode("\n", $plain);

        // Both cards should have their bottom border on the exact same last line
        $this->assertCount(5, $lines);
        $this->assertSame(2, substr_count($lines[4], '└'));
    }

    public function testH100DirectlyOnRowColumnBorderAlignsHeights(): void
    {
        $html = '<div class="row" style="gap: 1;">
            <div class="col-6 border h-100">Line 1<br>Line 2<br>Line 3</div>
            <div class="col-6 border h-100">Short</div>
        </div>';

        $plain = Util::stripAnsi(Termstrap::toAnsi($html, ['width' => 60, 'theme' => 'none']));
        $lines = explode("\n", $plain);

        $this->assertCount(5, $lines);
        $this->assertSame(2, substr_count($lines[4], '└'));
    }
}
