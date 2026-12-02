<?php

declare(strict_types=1);

namespace Termstrap\Renderer;

use Termstrap\Css\ComputedStyle;
use Termstrap\Util;

/**
 * Kitty Text Sizing Protocol (OSC 66) helper for headings (`h1`–`h6`) and
 * CSS `font-size` scaling.
 *
 * Emits `\x1b]66;<params>;<text>\x1b\\` and reserves the required extra blank
 * rows below scaled lines so subsequent rows never collide.
 */
final class TextSizing
{
    public static function scaleForNode(string $tag, ComputedStyle $style): float
    {
        if ($style->fontSizeSet) {
            return $style->fontSize;
        }

        return match (strtolower($tag)) {
            'h1' => 2.0,
            'h2' => 1.5,
            'h3' => 1.25,
            'h6', 'small' => 0.83,
            default => 1.0,
        };
    }

    /**
     * Maps a CSS font-size ratio (relative to 1rem = 1.0) to Kitty OSC 66
     * parameters and the number of extra blank rows to reserve below the line.
     *
     * @return array{params: string, extraRows: int}|null
     */
    public static function kittySpecForScale(float $scale): ?array
    {
        if ($scale >= 3.0) {
            return ['params' => 's=3', 'extraRows' => 2];
        }
        if ($scale >= 2.5) {
            return ['params' => 's=2', 'extraRows' => 1];
        }
        if ($scale >= 2.0) {
            return ['params' => 's=2:n=3:d=4:v=1', 'extraRows' => 1];
        }
        if ($scale >= 1.7) {
            return ['params' => 's=2:n=5:d=8:v=1', 'extraRows' => 1];
        }
        if ($scale >= 1.4) {
            return ['params' => 's=2:n=9:d=16:v=1', 'extraRows' => 1];
        }
        if ($scale > 0.0 && $scale <= 0.88) {
            return ['params' => 's=1:n=5:d=6:v=2', 'extraRows' => 0];
        }

        return null;
    }

    /**
     * Wraps each non-empty line in a Kitty OSC 66 sequence while stripping inner
     * ANSI codes from the OSC payload (Kitty applies the active SGR style to the
     * OSC 66 text) and preserving any leading SGR prefix.
     */
    public static function applyKitty(string $text, float $scale): string
    {
        $spec = self::kittySpecForScale($scale);
        if ($spec === null || $text === '') {
            return $text;
        }

        $lines = explode("\n", $text);
        $out = [];
        foreach ($lines as $line) {
            $plain = trim(Util::stripAnsi($line));
            if ($plain === '') {
                $out[] = $line;
                continue;
            }

            // Preserve leading SGR codes if present
            $prefix = '';
            if (preg_match('/^((?:\x1b\[[0-9;:]*m)+)/', $line, $m)) {
                $prefix = $m[1];
            }
            $suffix = $prefix !== '' ? "\x1b[m" : '';

            $out[] = $prefix . "\x1b]66;" . $spec['params'] . ';' . $plain . "\x1b\\" . $suffix;
            for ($r = 0; $r < $spec['extraRows']; $r++) {
                $out[] = '';
            }
        }

        return implode("\n", $out);
    }
}
