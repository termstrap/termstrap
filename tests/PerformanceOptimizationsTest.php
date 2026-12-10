<?php

declare(strict_types=1);

namespace Termstrap\Tests;

use Dom\HTMLDocument;
use PHPUnit\Framework\TestCase;
use Termstrap\Css\CssMatcher;
use Termstrap\Renderer\CodeHighlighter;
use Termstrap\Renderer\TerminalEnhancer;
use Termstrap\Termstrap;

final class PerformanceOptimizationsTest extends TestCase
{
    public function testCssMatcherPreservesHoverRulesAndSupportsHoverState(): void
    {
        $matcher = new CssMatcher('bootstrap', [
            'a.item { color: #112234 !important; } a.item:hover { color: #ff00ab !important; }',
        ]);

        $hasHoverRule = false;
        foreach ($matcher->rules as $rule) {
            if (str_contains($rule->selector, ':hover')) {
                $hasHoverRule = true;
                break;
            }
        }
        $this->assertTrue($hasHoverRule, 'CssMatcher::$rules must preserve :hover rules');

        $doc = HTMLDocument::createFromString(
            '<div><a class="item">Idle</a><a class="item" data-tui-hover="1">Hovered</a></div>',
            LIBXML_NOERROR,
        );
        $links = $doc->querySelectorAll('a.item');
        $this->assertSame(2, $links->length);

        $idleStyle = $matcher->computeStyleForNode($links[0], 80);
        $hoveredStyle = $matcher->computeStyleForNode($links[1], 80);

        $this->assertSame('#112234', $idleStyle->fgColor);
        $this->assertSame('#ff00ab', $hoveredStyle->fgColor);
    }

    public function testCssMatcherIndexMatchesUniversalComplexSelectors(): void
    {
        $matcher = new CssMatcher('bootstrap', [
            '.card > h1.title:not(.muted) { color: #abcdef !important; }',
            '#hero-badge { font-weight: bold !important; }',
            'p::before { content: "> "; }',
        ]);

        $doc = HTMLDocument::createFromString(
            '<div class="card container p-3">'
            . '<h1 class="title mb-3">Title</h1>'
            . '<h1 class="title muted">Muted</h1>'
            . '<span id="hero-badge" class="badge">Hot</span>'
            . '<p class="lead">Hello</p>'
            . '</div>',
            LIBXML_NOERROR,
        );

        $title = $doc->querySelector('h1.title:not(.muted)');
        $muted = $doc->querySelector('h1.muted');
        $badge = $doc->querySelector('#hero-badge');
        $para = $doc->querySelector('p.lead');

        $this->assertNotNull($title);
        $this->assertNotNull($muted);
        $this->assertNotNull($badge);
        $this->assertNotNull($para);

        $this->assertSame('#abcdef', $matcher->computeStyleForNode($title, 100)->fgColor);
        $this->assertNotSame('#abcdef', $matcher->computeStyleForNode($muted, 100)->fgColor);
        $this->assertTrue($matcher->computeStyleForNode($badge, 100)->bold);
        $pseudoBefore = $matcher->pseudoText($para, 100, null, 'before');
        $this->assertNotNull($pseudoBefore);
        $this->assertSame('> ', $pseudoBefore[0]);
    }

    public function testCodeHighlighterCachesAndRespectsPalette(): void
    {
        $a1 = CodeHighlighter::highlight('<?php echo $x;', 'php');
        $a2 = CodeHighlighter::highlight('<?php echo $x;', 'php');
        $b = CodeHighlighter::highlight('<?php echo $x;', 'php', ['--ts-code-keyword' => '#123456']);

        $this->assertSame($a1, $a2);
        $this->assertStringContainsString("\x1b[38;2;", $a1);
        $this->assertNotSame($a1, $b);
    }

    public function testApplyKittyCodeBordersDeduplicatesSprites(): void
    {
        $line1 = " \x1b[48;2;125;207;255m \x1b[m\x1b[48;2;26;27;38m  echo 1\x1b[m";
        $line2 = " \x1b[48;2;125;207;255m \x1b[m\x1b[48;2;26;27;38m  echo 2\x1b[m";
        $line3 = " \x1b[48;2;125;207;255m \x1b[m\x1b[48;2;26;27;38m  echo 3\x1b[m";

        $out = TerminalEnhancer::applyKittyCodeBorders($line1 . "\n" . $line2 . "\n" . $line3);

        $this->assertSame(1, substr_count($out, "\x1b_Ga=T,f=100,q=2,s=12,v=24,c=1,r=1,C=1,i=500000;"));
        $this->assertStringContainsString("\x1b_Ga=p,i=500000,p=2,c=1,r=1,C=1,q=2\x1b\\", $out);
        $this->assertStringContainsString("\x1b_Ga=p,i=500000,p=3,c=1,r=1,C=1,q=2\x1b\\", $out);
    }

    public function testRemoteImagesPlaceholderSkipsNetworkAndSupportsOverrides(): void
    {
        $tmpPng = sys_get_temp_dir() . '/termstrap_override_test_' . getmypid() . '.png';
        $im = imagecreatetruecolor(40, 40);
        $this->assertNotFalse($im);
        imagepng($im, $tmpPng);

        try {
            $remoteUrl = 'https://127.0.0.1:9/nonexistent-image.png';
            $html = '<p><img src="' . $remoteUrl . '" alt="Banner"></p>';

            $placeholderOut = Termstrap::toAnsi($html, [
                'width' => 80,
                'remote_images' => 'placeholder',
                'image_mode' => 'smart',
            ]);
            $this->assertStringContainsString('Image: Banner →', $placeholderOut);
            $this->assertStringContainsString($remoteUrl, $placeholderOut);

            $overrideOut = Termstrap::toAnsi($html, [
                'width' => 80,
                'remote_images' => 'placeholder',
                'image_mode' => 'smart',
                'color_mode' => 'truecolor',
                'image_path_overrides' => [$remoteUrl => $tmpPng],
            ]);
            $this->assertStringNotContainsString('Image: Banner →', $overrideOut);
        } finally {
            @unlink($tmpPng);
        }
    }
}
