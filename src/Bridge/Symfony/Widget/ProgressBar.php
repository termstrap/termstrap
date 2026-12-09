<?php

declare(strict_types=1);

namespace Termstrap\Bridge\Symfony\Widget;

use Termstrap\Renderer\Color;

/**
 * Renders a themed terminal progress bar for deployment and background tasks.
 */
final class ProgressBar
{
    public static function render(
        float $progress,
        int $width = 30,
        string $label = '',
        string $fillColor = '#7aa2f7',
        string $emptyColor = '#3b4261',
        string $fillChar = '█',
        string $emptyChar = '░',
    ): string {
        $ratio = max(0.0, min(1.0, $progress));
        $barWidth = max(1, $width);
        $filled = (int) round($ratio * $barWidth);
        $empty = max(0, $barWidth - $filled);

        $fillFg = Color::fgEscape($fillColor);
        $emptyFg = Color::fgEscape($emptyColor);
        $reset = "\x1b[0m";

        $bar = $fillFg . str_repeat($fillChar, $filled)
            . $emptyFg . str_repeat($emptyChar, $empty)
            . $reset;

        $pct = sprintf('%3d%%', (int) round($ratio * 100));

        return $label !== ''
            ? sprintf('%s %s %s', $label, $bar, $pct)
            : sprintf('%s %s', $bar, $pct);
    }
}
