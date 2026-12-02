<?php

declare(strict_types=1);

namespace Termstrap\Tests;

use PHPUnit\Framework\TestCase;
use Termstrap\Renderer\TextSizing;
use Termstrap\Termstrap;

final class TextSizingTest extends TestCase
{
    public function testKittySpecMappingForFontSizeScales(): void
    {
        $this->assertSame(['params' => 's=3', 'extraRows' => 2], TextSizing::kittySpecForScale(3.0));
        $this->assertSame(['params' => 's=2', 'extraRows' => 1], TextSizing::kittySpecForScale(2.875));
        $this->assertSame(['params' => 's=2:n=3:d=4:v=1', 'extraRows' => 1], TextSizing::kittySpecForScale(2.225));
        $this->assertSame(['params' => 's=2:n=5:d=8:v=1', 'extraRows' => 1], TextSizing::kittySpecForScale(1.9));
        $this->assertSame(['params' => 's=2:n=9:d=16:v=1', 'extraRows' => 1], TextSizing::kittySpecForScale(1.575));
        $this->assertNull(TextSizing::kittySpecForScale(1.0));
        $this->assertSame(['params' => 's=1:n=5:d=6:v=2', 'extraRows' => 0], TextSizing::kittySpecForScale(0.8));
    }

    public function testHeadingsAndCssFontSizeRenderWithKittyOsc66WhenEnabled(): void
    {
        $html = '<h1>Title</h1><h2>Section</h2><h3>Subsection</h3><p style="font-size: 0.8rem;">Footnote</p>';
        $termstrap = new Termstrap();

        $out = $termstrap->render($html, [
            'width' => 80,
            'theme' => 'tokyonight',
            'text_sizing' => 'kitty',
        ]);

        $this->assertStringContainsString("\x1b]66;s=2;Title\x1b\\", $out);
        $this->assertStringContainsString("\x1b]66;s=2:n=3:d=4:v=1;Section\x1b\\", $out);
        $this->assertStringContainsString("\x1b]66;s=2:n=5:d=8:v=1;Subsection\x1b\\", $out);
        $this->assertStringContainsString("\x1b]66;s=1:n=5:d=6:v=2;Footnote\x1b\\", $out);
    }

    public function testTextSizingOffByDefaultLeavesNoOsc66Sequences(): void
    {
        $html = '<h1>Title</h1><h2>Section</h2><p style="font-size: 2rem;">Big</p>';
        $termstrap = new Termstrap();

        $out = $termstrap->render($html, [
            'width' => 80,
            'theme' => 'tokyonight',
        ]);

        $this->assertStringNotContainsString("\x1b]66;", $out);
    }
}
