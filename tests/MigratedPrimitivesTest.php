<?php

declare(strict_types=1);

namespace Termstrap\Tests;

use PHPUnit\Framework\TestCase;
use Termstrap\Bridge\Symfony\Hover;
use Termstrap\Bridge\Symfony\Input\Keys;
use Termstrap\Bridge\Symfony\Input\MouseEvent;
use Termstrap\Image\ImageOverlay;
use Termstrap\Image\ImageOverlayCompositor;
use Termstrap\Renderer\Ansi;
use Termstrap\Renderer\CodeHighlighter;
use Termstrap\Renderer\TerminalEnhancer;
use Termstrap\Terminal\Capabilities;

final class MigratedPrimitivesTest extends TestCase
{
    public function testAnsiWidthTruncateAndFit(): void
    {
        $colored = "\e[31mhello\e[0m world";
        self::assertSame(11, Ansi::width($colored));
        self::assertSame("\e[31mhello\e[0m" . Ansi::RESET, Ansi::truncate($colored, 5));
        self::assertSame(8, Ansi::width(Ansi::fit('abc', 8)));

        // OSC 66 text-sizing width (s=2 doubles visible width)
        $osc66 = "\e]66;s=2;Hi\x07";
        self::assertSame(4, Ansi::width($osc66));
    }

    public function testCapabilitiesDetect(): void
    {
        $caps = Capabilities::detect('kitty');
        self::assertTrue($caps->kittyGraphics);

        $none = new Capabilities(synchronizedOutput: false);
        self::assertSame('hello', TerminalEnhancer::wrapSyncOutput('hello', $none));

        $sync = new Capabilities(synchronizedOutput: true);
        self::assertSame(
            TerminalEnhancer::SYNC_BEGIN . 'hello' . TerminalEnhancer::SYNC_END,
            TerminalEnhancer::wrapSyncOutput('hello', $sync),
        );
    }

    public function testOsc52Copy(): void
    {
        $seq = TerminalEnhancer::osc52Copy('abc');
        self::assertSame("\x1b]52;c;" . base64_encode('abc') . "\x1b\\", $seq);
    }

    public function testImageOverlayCompositorEmptyAndBasic(): void
    {
        self::assertSame("line1\nline2", ImageOverlayCompositor::composite("line1\nline2", [], 80));

        $overlay = new ImageOverlay(0, 0, 10, 2, "\x1b_Ga=T,f=100,s=100,v=50;AAAA\x1b\\");
        $out = ImageOverlayCompositor::composite('hello', [$overlay], 80);
        self::assertStringContainsString(',c=10,r=3,C=1', $out);
    }

    public function testCodeHighlighterLanguageFor(): void
    {
        self::assertSame('php', CodeHighlighter::languageFor('src/Foo.php'));
        self::assertSame('blade', CodeHighlighter::languageFor('views/home.blade.php'));
        self::assertSame('dockerfile', CodeHighlighter::languageFor('Dockerfile'));
        self::assertSame('dotenv', CodeHighlighter::languageFor('.env.local'));
        self::assertNull(CodeHighlighter::languageFor('README.unknownext'));
    }

    public function testKeysAndMouseEvent(): void
    {
        self::assertSame('up', Keys::normalize("\e[A"));
        self::assertSame('enter', Keys::normalize("\r"));
        self::assertSame('a', Keys::text('a'));
        self::assertNull(Keys::text("\e[A"));

        $mouse = MouseEvent::tryParse("\e[<0;10;5M");
        self::assertNotNull($mouse);
        self::assertSame(0, $mouse->button);
        self::assertSame(10, $mouse->x);
        self::assertSame(5, $mouse->y);
    }

    public function testHoverRange(): void
    {
        $highlighted = Hover::range('hello world', 0, 5);
        self::assertStringStartsWith(Hover::STYLE . 'hello', $highlighted);
        self::assertStringEndsWith(' world', $highlighted);
    }
}
