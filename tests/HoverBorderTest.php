<?php

declare(strict_types=1);

namespace Termstrap\Tests;

use PHPUnit\Framework\TestCase;
use Termstrap\Bridge\Symfony\Hover;

final class HoverBorderTest extends TestCase
{
    public function testBorderRecolorsBoxDrawingCharacters(): void
    {
        $line = '┌── Title ──┐';
        $styled = Hover::border($line, "\e[38;2;122;162;247m");

        self::assertStringContainsString("\e[38;2;122;162;247m┌──\e[39m", $styled);
        self::assertStringContainsString("\e[38;2;122;162;247m──┐\e[39m", $styled);
        self::assertStringContainsString(' Title ', $styled);
    }

    public function testBorderReplacesPrecedingFgAndRestoresActiveFg(): void
    {
        $origFg = "\e[38;2;86;95;137m";
        $hoverFg = "\e[38;2;122;162;247m";
        $line = $origFg . '┌── Title ──┐' . "\e[m";
        $styled = Hover::border($line, $hoverFg);

        self::assertStringNotContainsString($origFg . $hoverFg, $styled);
        self::assertStringContainsString($hoverFg . '┌──' . $origFg . ' Title ', $styled);
        self::assertStringEndsWith("\e[m", $styled);
    }
}
