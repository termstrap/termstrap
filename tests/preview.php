<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Termstrap\Termstrap;
use Termstrap\Tests\DifferentialParityTest;

$termWidth = (int) (getenv('WIDTH') ?: getenv('COLUMNS') ?: @exec('tput cols 2>/dev/null') ?: 0);

function formatHtml(string $html): string
{
    $trimmed = trim($html);
    if (str_contains($trimmed, "\n")) {
        return $trimmed;
    }

    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;

    $wrapped = '<div>' . $trimmed . '</div>';
    if (!@$dom->loadHTML('<?xml encoding="UTF-8">' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD)) {
        return $trimmed;
    }

    $root = $dom->getElementsByTagName('div')->item(0);
    if (!$root instanceof DOMElement) {
        return $trimmed;
    }

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $dom->saveHTML($child) . "\n";
    }

    return trim($out) ?: $trimmed;
}

function stripBgAndEmptyEdgeLines(string $ansi, bool $stripBg = true): string
{
    if ($stripBg) {
        // Remove 24-bit and 256-color background SGR sequences (48;2;r;g;b / 48;5;n)
        $ansi = (string) preg_replace('/\x1b\[48;(?:2;\d+;\d+;\d+|5;\d+)m/', '', $ansi);
        $ansi = (string) preg_replace('/;48;(?:2;\d+;\d+;\d+|5;\d+)/', '', $ansi);
        $ansi = (string) preg_replace('/48;(?:2;\d+;\d+;\d+|5;\d+);/', '', $ansi);
    }

    $lines = explode("\n", $ansi);
    $isBlank = static fn (string $line): bool => trim((string) preg_replace('/\x1b\[[0-9;]*m/', '', $line)) === '';

    while ($lines !== [] && $isBlank($lines[0])) {
        array_shift($lines);
    }
    while ($lines !== [] && $isBlank($lines[count($lines) - 1])) {
        array_pop($lines);
    }

    return implode("\n", array_map(static fn (string $l): string => rtrim($l, ' '), $lines));
}

function renderSourceBlock(string $label, string $code, string $lang, int $width): void
{
    $formatted = $lang === 'html' ? formatHtml($code) : trim($code);
    $escaped = htmlspecialchars($formatted, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = "<pre><code class=\"language-{$lang}\">{$escaped}</code></pre>";
    $rendered = stripBgAndEmptyEdgeLines(Termstrap::toAnsi($html, ['width' => $width, 'theme' => 'none']), true);

    echo "\033[2;37m[{$label}]\033[0m\n";
    echo $rendered . "\n";
}

foreach (DifferentialParityTest::provideRenderCases() as $title => [$html, $opts]) {
    if ($termWidth > 0) {
        $opts['width'] = $termWidth;
    }
    $width = (int) ($opts['width'] ?? 80);

    echo "\n\033[1;36m=== {$title} (width: {$width}) ===\033[0m\n";
    if (!empty($opts['stylesheets']) && is_array($opts['stylesheets'])) {
        renderSourceBlock('CSS', implode("\n", $opts['stylesheets']), 'css', $width);
    }
    renderSourceBlock('HTML', $html, 'html', $width);
    echo "\n\033[2;37m[Rendu]\033[0m\n\n";
    echo stripBgAndEmptyEdgeLines(Termstrap::toAnsi($html, $opts), false) . "\n";
}
