<?php

declare(strict_types=1);

namespace Termstrap\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Termstrap\Termstrap;

final class DifferentialParityTest extends TestCase
{
    /**
     * Single source of truth for both PHPUnit and `make preview`.
     *
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: callable(string, self): void}>
     */
    public static function provideRenderCases(): array
    {
        return [
            'Headings with marker tinting' => [
                '<h1>Title One</h1><h2>Title Two</h2><h3>Title Three</h3>',
                ['width' => 60, 'theme' => 'none'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('Title One', $native);
                    $test->assertStringContainsString('Title Two', $native);
                    $test->assertStringContainsString('Title Three', $native);
                },
            ],
            'Inline styles & colors' => [
                '<p>This is <strong style="color: #ff0000;">Bold Red</strong> and <em style="color: #00ff00;">Italic Green</em>.</p>',
                ['width' => 50, 'theme' => 'none'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('Bold Red', $native);
                    $test->assertStringContainsString('Italic Green', $native);
                    $test->assertStringContainsString("\x1b[", $native);
                },
            ],
            'Bordered box with padding' => [
                '<div class="border rounded p-1">Box Content</div>',
                ['width' => 40, 'theme' => 'none'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('Box Content', $native);
                    $test->assertStringContainsString('╭', $native);
                    $test->assertStringContainsString('╯', $native);
                },
            ],
            'Lists (ul / ol)' => [
                '<ul><li>First item</li><li>Second item</li></ul><ol><li>One</li><li>Two</li></ol>',
                ['width' => 40, 'theme' => 'none'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('First item', $native);
                    $test->assertStringContainsString('Second item', $native);
                    $test->assertStringContainsString('1.', $native);
                    $test->assertStringContainsString('One', $native);
                    $test->assertStringContainsString('2.', $native);
                    $test->assertStringContainsString('Two', $native);
                },
            ],
            'Table' => [
                '<table><thead><tr><th>User</th><th>Role</th></tr></thead><tbody><tr><td>Alice</td><td>Admin</td></tr><tr><td>Bob</td><td>User</td></tr></tbody></table>',
                ['width' => 40, 'theme' => 'none'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('User', $native);
                    $test->assertStringContainsString('Role', $native);
                    $test->assertStringContainsString('Alice', $native);
                    $test->assertStringContainsString('Admin', $native);
                    $test->assertStringContainsString('Bob', $native);
                },
            ],
            'Grid stacked (width 70)' => [
                '<div class="row"><div class="col-md-6 border">Col A</div><div class="col-md-6 border">Col B</div></div>',
                ['width' => 70, 'theme' => 'bootstrap'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('Col A', $native);
                    $test->assertStringContainsString('Col B', $native);
                },
            ],
            'Grid side-by-side (width 120)' => [
                '<div class="row"><div class="col-md-6 border">Col A</div><div class="col-md-6 border">Col B</div></div>',
                ['width' => 120, 'theme' => 'bootstrap'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('Col A', $native);
                    $test->assertStringContainsString('Col B', $native);
                    $stacked = Termstrap::toAnsi('<div class="row"><div class="col-md-6 border">Col A</div><div class="col-md-6 border">Col B</div></div>', ['width' => 70, 'theme' => 'bootstrap']);
                    $test->assertLessThan(substr_count($stacked, "\n"), substr_count($native, "\n"));
                },
            ],
            'Background fill' => [
                '<div style="background-color: #212529; color: #ffffff;">Dark Box with <span style="font-weight: bold;">Bold</span> text</div>',
                ['width' => 40, 'theme' => 'none'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('Dark Box with', $native);
                    $test->assertStringContainsString('Bold', $native);
                    $test->assertStringContainsString("\x1b[", $native);
                },
            ],
            'Drop shadow' => [
                '<div style="border: 1px solid #ffffff; box-shadow: 1;">Card</div>',
                ['width' => 30, 'theme' => 'none'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('Card', $native);
                    $test->assertStringContainsString('┌', $native);
                },
            ],
            'Code block' => [
                '<pre><code class="language-php">echo "Hello World";</code></pre>',
                ['width' => 50, 'theme' => 'none', 'disable_syntax_highlight' => true],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('echo "Hello World";', $native);
                },
            ],
            'OSC8 hyperlinks' => [
                '<p>Visit <a href="https://example.com">Example</a> website.</p>',
                ['width' => 60, 'theme' => 'none', 'link_mode' => 'osc8'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('https://example.com', $native);
                    $test->assertStringContainsString(']8;id=', $native);
                },
            ],
            'Footnotes link mode' => [
                '<p>See <a href="https://php.net">PHP</a> and <a href="https://symfony.com">Symfony</a>.</p>',
                ['width' => 60, 'theme' => 'none', 'link_mode' => 'footnotes'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('[1]', $native);
                    $test->assertStringContainsString('[2]', $native);
                    $test->assertStringContainsString('https://php.net', $native);
                    $test->assertStringContainsString('https://symfony.com', $native);
                },
            ],
            'Nested 12-column remainder (width 83)' => [
                '<div class="row">
            <div class="col-7 border">
                <div class="row">
                    <div class="col-4 border">Sub 1</div>
                    <div class="col-4 border">Sub 2</div>
                    <div class="col-4 border">Sub 3</div>
                </div>
            </div>
            <div class="col-5 border">Side</div>
        </div>',
                ['width' => 83, 'theme' => 'none'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('Sub 1', $native);
                    $test->assertStringContainsString('Sub 2', $native);
                    $test->assertStringContainsString('Sub 3', $native);
                    $test->assertStringContainsString('Side', $native);
                },
            ],
            'CSS origin & !important cascade' => [
                '<h2 id="main-title" class="override" style="color: #ffc107;">Styled Title</h2>',
                ['width' => 50, 'theme' => 'none', 'stylesheets' => ['#main-title { color: #0d6efd; font-weight: normal; } .override { color: #dc3545 !important; }']],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('Styled Title', $native);
                    $test->assertStringContainsString('220;53;69', $native);
                },
            ],
            'Nested var() fallback & calc()' => [
                '<div class="box border">Calc & Var</div>',
                ['width' => 60, 'theme' => 'none', 'stylesheets' => [':root { --base-w: 20px; --computed-w: calc(var(--missing-var, var(--base-w)) + 10px); } .box { width: var(--computed-w); color: var(--unfound, #008080); }']],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('Ca', $native);
                    $test->assertStringContainsString('Va', $native);
                    $test->assertStringContainsString('0;128;128', $native);
                },
            ],
            'Unicode CJK wrapping' => [
                '<p style="border: 1px solid #738087;">日本語の長いテキストの折り返しテストです。端末の幅に応じて綺麗に改行される必要があります。</p>',
                ['width' => 35, 'theme' => 'none'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('日本語', $native);
                    $test->assertGreaterThan(1, substr_count($native, "\n"));
                },
            ],
            'OSC8 multiline wrapping' => [
                '<p>Check out <a href="https://very-long-domain-name-example.com/some/deep/resource/path">This is a rather long anchor link text that is intentionally designed to wrap across lines</a> inside the terminal.</p>',
                ['width' => 45, 'theme' => 'none', 'link_mode' => 'osc8'],
                static function (string $native, self $test): void {
                    $test->assertStringContainsString('https://very-long-domain-name-example.com/some/deep/resource/path', $native);
                    $test->assertStringContainsString(']8;id=', $native);
                    $test->assertGreaterThan(1, substr_count($native, "\n"));
                },
            ],
        ];
    }

    /**
     * @param array<string, mixed> $opts
     * @param callable(string, self): void $assert
     */
    #[DataProvider('provideRenderCases')]
    public function testRenderCase(string $html, array $opts, callable $assert): void
    {
        $native = Termstrap::toAnsi($html, $opts);
        $assert($native, $this);
    }

    public function testAllBreakpointBoundaries(): void
    {
        $html = '<div class="row">
            <div class="col-sm-6 col-md-4 col-lg-3 col-xl-2 col-xxl-1 border">Item A</div>
            <div class="col-sm-6 col-md-4 col-lg-3 col-xl-2 col-xxl-1 border">Item B</div>
        </div>';

        $boundaryWidths = [69, 70, 99, 100, 129, 130, 159, 160, 189, 190];
        foreach ($boundaryWidths as $w) {
            $native = Termstrap::toAnsi($html, ['width' => $w, 'theme' => 'bootstrap']);
            $this->assertStringContainsString('Item A', $native, "Failed at width {$w}");
            $this->assertStringContainsString('Item B', $native, "Failed at width {$w}");
        }
    }
}
