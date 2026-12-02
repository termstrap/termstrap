<?php

declare(strict_types=1);

namespace Termstrap\Renderer;

use Termstrap\Util;

/**
 * Language-aware code block wrapper that breaks long lines at safe token
 * boundaries and appends the appropriate line-continuation character so
 * copy-pasted commands remain executable.
 */
final class CodeWrapper
{
    private const SHELL_LANGS = ['bash', 'sh', 'shell', 'zsh', 'fish', 'ash', 'dash', 'ksh', 'console', 'terminal'];
    private const POWERSHELL_LANGS = ['powershell', 'pwsh', 'ps1'];
    private const BATCH_LANGS = ['cmd', 'bat', 'batch', 'dos'];
    private const DOCKERFILE_LANGS = ['dockerfile', 'docker'];

    public static function supportsLanguage(string $lang): bool
    {
        return self::configForLanguage($lang) !== null;
    }

    public static function wrap(string $code, int $width, string $lang): string
    {
        if ($width <= 0 || $code === '') {
            return $code;
        }

        $config = self::configForLanguage($lang);
        if ($config === null) {
            return $code;
        }

        $lines = explode("\n", $code);
        $result = [];

        $heredocEnd = null;
        $heredocStripTabs = false;
        $psHereStringEnd = null;

        foreach ($lines as $line) {
            // Inside a shell/Dockerfile heredoc: never wrap
            if ($heredocEnd !== null) {
                $result[] = $line;
                $check = $heredocStripTabs ? ltrim($line, "\t") : $line;
                if ($check === $heredocEnd) {
                    $heredocEnd = null;
                    $heredocStripTabs = false;
                }
                continue;
            }

            // Inside a PowerShell here-string: never wrap
            if ($psHereStringEnd !== null) {
                $result[] = $line;
                if (str_starts_with($line, $psHereStringEnd)) {
                    $psHereStringEnd = null;
                }
                continue;
            }

            // Detect start of heredoc (shell / dockerfile)
            if ($config['heredoc'] && preg_match('/(?<!<)<<(?!<)(-?)\s*(?:([\'"])([A-Za-z_][A-Za-z0-9_-]*)\2|\\\\?([A-Za-z_][A-Za-z0-9_-]*))/', $line, $m)) {
                $heredocStripTabs = $m[1] === '-';
                $heredocEnd = $m[3] !== '' ? $m[3] : $m[4];
                $result[] = $line;
                continue;
            }

            // Detect start of PowerShell here-string
            if ($config['psHereString']) {
                $trimmedRight = rtrim($line);
                if (str_ends_with($trimmedRight, '@"')) {
                    $psHereStringEnd = '"@';
                    $result[] = $line;
                    continue;
                }
                if (str_ends_with($trimmedRight, "@'")) {
                    $psHereStringEnd = "'@";
                    $result[] = $line;
                    continue;
                }
            }

            if (Util::visualWidth($line) <= $width) {
                $result[] = $line;
                continue;
            }

            foreach (self::wrapLogicalLine($line, $width, $config) as $wrapped) {
                $result[] = $wrapped;
            }
        }

        return implode("\n", $result);
    }

    /**
     * @return array{
     *     continuation: string,
     *     escape: string,
     *     implicitOps: list<string>,
     *     commentPrefixes: list<string>,
     *     inlineCommentChar: ?string,
     *     heredoc: bool,
     *     psHereString: bool,
     * }|null
     */
    private static function configForLanguage(string $lang): ?array
    {
        $normalized = strtolower(trim($lang));
        if ($normalized === '') {
            return null;
        }

        if (in_array($normalized, self::SHELL_LANGS, true)) {
            return [
                'continuation' => '\\',
                'escape' => '\\',
                'implicitOps' => ['|', '&&', '||'],
                'commentPrefixes' => ['#'],
                'inlineCommentChar' => '#',
                'heredoc' => true,
                'psHereString' => false,
            ];
        }

        if (in_array($normalized, self::POWERSHELL_LANGS, true)) {
            return [
                'continuation' => '`',
                'escape' => '`',
                'implicitOps' => ['|'],
                'commentPrefixes' => ['#'],
                'inlineCommentChar' => '#',
                'heredoc' => false,
                'psHereString' => true,
            ];
        }

        if (in_array($normalized, self::BATCH_LANGS, true)) {
            return [
                'continuation' => '^',
                'escape' => '^',
                'implicitOps' => ['|', '&&', '||'],
                'commentPrefixes' => ['::', 'REM ', 'rem '],
                'inlineCommentChar' => null,
                'heredoc' => false,
                'psHereString' => false,
            ];
        }

        if (in_array($normalized, self::DOCKERFILE_LANGS, true)) {
            return [
                'continuation' => '\\',
                'escape' => '\\',
                'implicitOps' => ['|', '&&', '||'],
                'commentPrefixes' => ['#'],
                'inlineCommentChar' => null,
                'heredoc' => true,
                'psHereString' => false,
            ];
        }

        return null;
    }

    /**
     * @param array{
     *     continuation: string,
     *     escape: string,
     *     implicitOps: list<string>,
     *     commentPrefixes: list<string>,
     *     inlineCommentChar: ?string,
     *     heredoc: bool,
     *     psHereString: bool,
     * } $config
     * @return list<string>
     */
    private static function wrapLogicalLine(string $line, int $width, array $config): array
    {
        $trimmedLeft = ltrim($line, " \t");
        $indent = substr($line, 0, strlen($line) - strlen($trimmedLeft));

        // Full-line comments: wrap cleanly and repeat the comment prefix so copy-paste stays a comment
        foreach ($config['commentPrefixes'] as $prefix) {
            if (str_starts_with($trimmedLeft, $prefix)) {
                return self::wrapCommentLine($indent, $prefix, substr($trimmedLeft, strlen($prefix)), $width);
            }
        }

        $tokens = self::tokenize($trimmedLeft, $config['escape'], $config['inlineCommentChar']);
        if (count($tokens) <= 1) {
            return [$line];
        }

        $contChar = $config['continuation'];
        $implicitOps = $config['implicitOps'];
        $contIndent = Util::visualWidth($indent) + 12 < $width ? $indent . '  ' : $indent;

        $out = [];
        $current = $indent . $tokens[0];
        $lastToken = $tokens[0];
        $total = count($tokens);

        for ($i = 1; $i < $total; $i++) {
            $token = $tokens[$i];
            $isLast = ($i === $total - 1);
            $candidate = $current . ' ' . $token;
            $candidateW = Util::visualWidth($candidate);

            // Reserve space for trailing " \" if more tokens follow and this token isn't an implicit continuation op
            $reserved = (!$isLast && !in_array($token, $implicitOps, true))
                ? Util::visualWidth($contChar) + 1
                : 0;

            if ($candidateW + $reserved <= $width) {
                $current = $candidate;
                $lastToken = $token;
            } else {
                // Finalize current line with continuation char unless already implicit or already ending with it
                if (
                    !in_array($lastToken, $implicitOps, true)
                    && $lastToken !== $contChar
                    && !str_ends_with($current, ' ' . $contChar)
                ) {
                    $current .= ' ' . $contChar;
                }
                $out[] = $current;
                $current = $contIndent . $token;
                $lastToken = $token;
            }
        }

        $out[] = $current;

        return $out;
    }

    /**
     * Wraps a full-line comment on word boundaries while keeping every wrapped line commented.
     *
     * @return list<string>
     */
    private static function wrapCommentLine(string $indent, string $prefix, string $body, int $width): array
    {
        $prefixWithSpace = str_ends_with($prefix, ' ') ? $prefix : $prefix . ' ';
        $words = preg_split('/\s+/', trim($body), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (empty($words)) {
            return [$indent . rtrim($prefix)];
        }

        $linePrefix = $indent . $prefixWithSpace;
        $out = [];
        $current = $linePrefix . $words[0];

        for ($i = 1, $n = count($words); $i < $n; $i++) {
            $candidate = $current . ' ' . $words[$i];
            if (Util::visualWidth($candidate) <= $width) {
                $current = $candidate;
            } else {
                $out[] = $current;
                $current = $linePrefix . $words[$i];
            }
        }

        $out[] = $current;

        return $out;
    }

    /**
     * Splits a command line into whitespace-separated tokens while keeping
     * quoted strings, escaped spaces, and trailing inline comments intact.
     *
     * @return list<string>
     */
    private static function tokenize(string $input, string $escapeChar, ?string $inlineCommentChar): array
    {
        $tokens = [];
        $len = strlen($input);
        $current = '';
        $quote = null; // null, "'", or '"'

        for ($i = 0; $i < $len; $i++) {
            $ch = $input[$i];

            if ($quote !== null) {
                $current .= $ch;
                if ($ch === $quote) {
                    $quote = null;
                } elseif ($quote === '"' && $ch === $escapeChar && $i + 1 < $len) {
                    $current .= $input[++$i];
                }
                continue;
            }

            // Escaped character outside quotes (e.g. "foo\ bar") stays attached to current token
            if ($ch === $escapeChar && $i + 1 < $len) {
                $current .= $ch . $input[++$i];
                continue;
            }

            if ($ch === "'" || $ch === '"') {
                $quote = $ch;
                $current .= $ch;
                continue;
            }

            if ($ch === ' ' || $ch === "\t") {
                if ($current !== '') {
                    $tokens[] = $current;
                    $current = '';
                }
                continue;
            }

            // Inline comment starting at a token boundary: keep the entire remainder as one token
            if ($inlineCommentChar !== null && $ch === $inlineCommentChar && $current === '') {
                $tokens[] = substr($input, $i);
                return $tokens;
            }

            $current .= $ch;
        }

        if ($current !== '') {
            $tokens[] = $current;
        }

        return $tokens;
    }
}
