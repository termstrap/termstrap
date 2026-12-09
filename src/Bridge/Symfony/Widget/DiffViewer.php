<?php

declare(strict_types=1);

namespace Termstrap\Bridge\Symfony\Widget;

use Symfony\Component\Tui\Ansi\AnsiUtils;
use Termstrap\Renderer\Color;

/**
 * Renders unified git diffs with line numbers, +/-/hunk coloring, and viewport slicing.
 */
final class DiffViewer
{
    public static function render(
        string $diff,
        int $width = 80,
        int $offset = 0,
        ?int $limit = null,
        string $addColor = '#9ece6a',
        string $delColor = '#f7768e',
        string $hunkColor = '#7aa2f7',
        string $gutterColor = '#565f89',
    ): string {
        if ($diff === '') {
            return '';
        }

        $lines = preg_split('/\R/', $diff) ?: [];
        if ($lines !== [] && end($lines) === '' && (str_ends_with($diff, "\n") || str_ends_with($diff, "\r"))) {
            array_pop($lines);
        }

        $addFg = Color::fgEscape($addColor);
        $delFg = Color::fgEscape($delColor);
        $hunkFg = Color::fgEscape($hunkColor);
        $gutterFg = Color::fgEscape($gutterColor);
        $reset = "\x1b[0m";

        $oldLine = 0;
        $newLine = 0;
        $out = [];

        foreach ($lines as $idx => $line) {
            if (preg_match('/^@@ -(\d+)(?:,\d+)? \+(\d+)(?:,\d+)? @@/', $line, $m) === 1) {
                $oldLine = (int) $m[1];
                $newLine = (int) $m[2];
                $out[] = self::truncate($hunkFg . $line . $reset, $width);
                continue;
            }

            if (
                str_starts_with($line, '+++')
                || str_starts_with($line, '---')
                || str_starts_with($line, 'diff ')
                || str_starts_with($line, 'index ')
                || str_starts_with($line, 'new file mode ')
                || str_starts_with($line, 'deleted file mode ')
            ) {
                $out[] = self::truncate($hunkFg . $line . $reset, $width);
                continue;
            }

            if (str_starts_with($line, '\\ No newline')) {
                $out[] = self::truncate($gutterFg . $line . $reset, $width);
                continue;
            }

            if (str_starts_with($line, '+')) {
                $gutter = sprintf('%s%4s %4d │%s ', $gutterFg, '', $newLine++, $reset);
                $out[] = self::truncate($gutter . $addFg . $line . $reset, $width);
            } elseif (str_starts_with($line, '-')) {
                $gutter = sprintf('%s%4d %4s │%s ', $gutterFg, $oldLine++, '', $reset);
                $out[] = self::truncate($gutter . $delFg . $line . $reset, $width);
            } else {
                $numOld = $oldLine > 0 ? (string) $oldLine++ : (string) ($idx + 1);
                $numNew = $newLine > 0 ? (string) $newLine++ : '';
                $gutter = sprintf('%s%4s %4s │%s ', $gutterFg, $numOld, $numNew, $reset);
                $out[] = self::truncate($gutter . $line, $width);
            }
        }

        if ($offset > 0) {
            $out = array_slice($out, $offset);
        }
        if ($limit !== null && $limit >= 0) {
            $out = array_slice($out, 0, $limit);
        }

        return implode("\n", $out);
    }

    private static function truncate(string $line, int $width): string
    {
        if ($width <= 0) {
            return $line;
        }

        return AnsiUtils::truncateToWidth($line, $width, '');
    }
}
