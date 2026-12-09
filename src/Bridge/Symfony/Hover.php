<?php

declare(strict_types=1);

namespace Termstrap\Bridge\Symfony;

use Symfony\Component\Tui\Ansi\AnsiUtils;

/**
 * Hover highlight helper: overlays a background (and underline) on a visible
 * column range of an ANSI line without disturbing the surrounding styles.
 */
final class Hover
{
    /** TokyoNight selection background (#3b4261) + underline. */
    public const STYLE = "\e[48;2;59;66;97m\e[4m";

    /** Subtle full-row highlight (#292e42), no underline. */
    public const ROW_STYLE = "\e[48;2;41;46;66m";

    public static function range(string $line, int $startCol, int $endCol, string $style = self::STYLE): string
    {
        $total = AnsiUtils::visibleWidth($line);
        $endCol = min($endCol, $total);
        if ($startCol < 0 || $endCol <= $startCol) {
            return $line;
        }

        $before = 0 === $startCol ? '' : AnsiUtils::sliceByColumn($line, 0, $startCol);
        $mid = AnsiUtils::sliceByColumn($line, $startCol, $endCol - $startCol);
        $after = $endCol >= $total ? '' : AnsiUtils::sliceByColumn($line, $endCol, $total - $endCol);

        // Keep the replayed leading SGR state first, then force the hover style,
        // and re-apply it after any reset inside the span.
        $leading = '';
        if (1 === preg_match('/^((?:\e\[[0-9;:]*m)*)(.*)$/s', $mid, $m)) {
            $leading = $m[1];
            $mid = $m[2];
        }
        $mid = preg_replace('/\e\[0?m/', "\e[m" . $style, $mid) ?? $mid;

        return $before . $leading . $style . $mid . "\e[24m\e[49m" . $after;
    }

    /**
     * Recolors box-drawing border characters on a line (or column slice) without
     * altering layout or surrounding text styles.
     */
    public static function border(
        string $line,
        string $borderColorSgr,
        int $startCol = 0,
        ?int $endCol = null,
    ): string {
        $total = AnsiUtils::visibleWidth($line);
        $end = $endCol === null ? $total : min($endCol, $total);
        if ($startCol < 0 || $end <= $startCol) {
            return $line;
        }

        $before = 0 === $startCol ? '' : AnsiUtils::sliceByColumn($line, 0, $startCol);
        $mid = (0 === $startCol && $end >= $total)
            ? $line
            : AnsiUtils::sliceByColumn($line, $startCol, $end - $startCol);
        $after = $end >= $total ? '' : AnsiUtils::sliceByColumn($line, $end, $total - $end);

        return $before . self::recolorBorders($mid, $borderColorSgr) . $after;
    }

    private static function recolorBorders(string $text, string $borderColorSgr): string
    {
        $pattern = '/(\e\[[0-9;:]*m)|([┌─┐│└┘╭╮╰╯├┤┬┴┼═║╔╗╚╝╠╣╦╩╬┏┓┗┛┃━]+)/u';
        $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if ($parts === false) {
            return $text;
        }

        $out = '';
        $activeFg = '';
        $pendingFg = '';

        foreach ($parts as $part) {
            if (str_starts_with($part, "\e[") && str_ends_with($part, 'm')) {
                $params = substr($part, 2, -1);
                if ($params === '' || $params === '0') {
                    $activeFg = '';
                    $pendingFg = '';
                    $out .= $part;
                } elseif ($params === '39') {
                    $activeFg = '';
                    $pendingFg = '';
                    $out .= $part;
                } elseif (1 === preg_match('/^(?:3[0-7]|9[0-7]|38;[0-9;:]+)$/', $params)) {
                    // Hold standalone fg SGR until we know whether a border run follows.
                    if ($pendingFg !== '') {
                        $out .= $pendingFg;
                    }
                    $pendingFg = $part;
                    $activeFg = $part;
                } else {
                    if ($pendingFg !== '') {
                        $out .= $pendingFg;
                        $pendingFg = '';
                    }
                    $out .= $part;
                }
                continue;
            }

            if (1 === preg_match('/^[┌─┐│└┘╭╮╰╯├┤┬┴┼═║╔╗╚╝╠╣╦╩╬┏┓┗┛┃━]+$/u', $part)) {
                // Discard any fg SGR immediately preceding the border run, then restore
                // the active fg (or reset to default) after the border run.
                $pendingFg = '';
                $restore = $activeFg !== '' ? $activeFg : "\e[39m";
                $out .= $borderColorSgr . $part . $restore;
                continue;
            }

            if ($pendingFg !== '') {
                $out .= $pendingFg;
                $pendingFg = '';
            }
            $out .= $part;
        }

        if ($pendingFg !== '') {
            $out .= $pendingFg;
        }

        return $out;
    }
}
