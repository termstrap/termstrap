<?php

declare(strict_types=1);

namespace Termstrap\Renderer;

use Tempest\Highlight\Highlighter;
use Tempest\Highlight\TerminalTheme;
use Tempest\Highlight\Tokens\TokenType;
use Throwable;

final class TermstrapTerminalTheme implements TerminalTheme
{
    /**
     * @param array<string, string> $palette
     */
    public function __construct(
        private array $palette = [],
    ) {}

    public function before(TokenType $tokenType): string
    {
        $val = $tokenType->getValue();
        $varName = match ($val) {
            'keyword' => '--ts-code-keyword',
            'property' => '--ts-code-function',
            'type' => '--ts-code-type',
            'value', 'literal' => '--ts-code-string',
            'number' => '--ts-code-number',
            'comment' => '--ts-code-comment',
            'operator' => '--ts-code-operator',
            'variable', 'injection' => '--ts-code-variable',
            'attribute' => '--ts-code-attribute',
            'generic' => '--ts-code-name',
            default => '--ts-code-name',
        };

        $color = $this->palette[$varName] ?? CodeHighlighter::DEFAULT_CODE_PALETTE[$varName];
        return Color::fgEscape($color);
    }

    public function after(TokenType $tokenType): string
    {
        return "\x1b[m";
    }

    public function escape(string $content): string
    {
        return $content;
    }
}

final class CodeHighlighter
{
    /** @var array<string, Highlighter> */
    private static array $highlighterCache = [];

    /** @var array<string, string> */
    private static array $outputCache = [];

    private const MAX_OUTPUT_CACHE = 256;

    public const DEFAULT_CODE_PALETTE = [
        '--ts-code-name'      => '#f8f9fa',
        '--ts-code-keyword'   => '#e685b5',
        '--ts-code-function'  => '#6ea8fe',
        '--ts-code-type'      => '#6edff6',
        '--ts-code-builtin'   => '#c29ffa',
        '--ts-code-string'    => '#75b798',
        '--ts-code-number'    => '#ffda6a',
        '--ts-code-comment'   => '#9aa0a6',
        '--ts-code-operator'  => '#dee2e6',
        '--ts-code-variable'  => '#f8f9fa',
        '--ts-code-constant'  => '#c29ffa',
        '--ts-code-tag'       => '#e685b5',
        '--ts-code-attribute' => '#6ea8fe',
        '--ts-code-regex'     => '#63e6be',
        '--ts-code-escape'    => '#ffbf69',
        '--ts-code-deleted'   => '#ea868f',
        '--ts-code-inserted'  => '#75b798',
        '--ts-code-heading'   => '#6ea8fe',
    ];

    /**
     * @param array<string, string> $vars
     */
    public static function highlight(string $code, string $lang, array $vars = []): string
    {
        $lang = strtolower(trim($lang));
        if ($lang === 'text' || $lang === 'plaintext' || $lang === 'none') {
            return $code;
        }

        $paletteVars = [];
        foreach ($vars as $k => $v) {
            if (str_starts_with((string) $k, '--ts-code-')) {
                $paletteVars[$k] = $v;
            }
        }
        ksort($paletteVars);
        $paletteKey = '';
        foreach ($paletteVars as $k => $v) {
            $paletteKey .= $k . '=' . $v . ';';
        }
        $cacheKey = 'k_' . hash('xxh64', $lang . "\0" . $paletteKey . "\0" . $code);
        if (isset(self::$outputCache[$cacheKey])) {
            $cached = self::$outputCache[$cacheKey];
            unset(self::$outputCache[$cacheKey]);
            self::$outputCache[$cacheKey] = $cached;

            return $cached;
        }

        try {
            $hl = self::getHighlighter($vars);
            $result = ($lang === '' || $lang === 'auto')
                ? $hl->parse($code, 'php')
                : $hl->parse($code, $lang);
        } catch (Throwable) {
            return $code;
        }

        if (count(self::$outputCache) >= self::MAX_OUTPUT_CACHE) {
            array_shift(self::$outputCache);
        }
        self::$outputCache[$cacheKey] = $result;

        return $result;
    }

    public static function clearCache(): void
    {
        self::$outputCache = [];
    }

    /**
     * @param array<string, string> $vars
     */
    private static function getHighlighter(array $vars): Highlighter
    {
        $cacheKey = '';
        foreach ($vars as $k => $v) {
            if (str_starts_with((string) $k, '--ts-code-')) {
                $cacheKey .= $k . '=' . $v . ';';
            }
        }

        if (isset(self::$highlighterCache[$cacheKey])) {
            return self::$highlighterCache[$cacheKey];
        }

        if (count(self::$highlighterCache) >= 32) {
            self::$highlighterCache = [];
        }

        return self::$highlighterCache[$cacheKey] = new Highlighter(new TermstrapTerminalTheme($vars));
    }

    private const BY_EXTENSION = [
        'php' => 'php',
        'phtml' => 'php',
        'inc' => 'php',
        'js' => 'js',
        'mjs' => 'js',
        'cjs' => 'js',
        'ts' => 'ts',
        'mts' => 'ts',
        'cts' => 'ts',
        'jsx' => 'jsx',
        'tsx' => 'tsx',
        'go' => 'go',
        'rs' => 'rust',
        'py' => 'python',
        'rb' => 'ruby',
        'java' => 'java',
        'kt' => 'kotlin',
        'kts' => 'kotlin',
        'swift' => 'swift',
        'c' => 'c',
        'h' => 'c',
        'cpp' => 'cpp',
        'cc' => 'cpp',
        'cxx' => 'cpp',
        'hpp' => 'cpp',
        'hh' => 'cpp',
        'cs' => 'csharp',
        'gd' => 'gdscript',
        'css' => 'css',
        'scss' => 'scss',
        'html' => 'html',
        'htm' => 'html',
        'vue' => 'vue',
        'svelte' => 'svelte',
        'twig' => 'twig',
        'xml' => 'xml',
        'svg' => 'xml',
        'xsd' => 'xml',
        'xlf' => 'xml',
        'json' => 'json',
        'yaml' => 'yaml',
        'yml' => 'yaml',
        'neon' => 'yaml',
        'toml' => 'toml',
        'ini' => 'ini',
        'cfg' => 'ini',
        'sql' => 'sql',
        'graphql' => 'graphql',
        'gql' => 'graphql',
        'sh' => 'bash',
        'bash' => 'bash',
        'zsh' => 'bash',
        'md' => 'markdown',
        'markdown' => 'markdown',
        'diff' => 'diff',
        'patch' => 'diff',
        'tf' => 'terraform',
        'env' => 'dotenv',
    ];

    private const BY_BASENAME = [
        'dockerfile' => 'dockerfile',
        'containerfile' => 'dockerfile',
        'makefile' => 'bash',
        '.env' => 'dotenv',
        '.htaccess' => 'apache',
    ];

    public static function languageFor(string $path): ?string
    {
        $base = strtolower(basename($path));
        if (str_ends_with($base, '.blade.php')) {
            return 'blade';
        }
        if (isset(self::BY_BASENAME[$base])) {
            return self::BY_BASENAME[$base];
        }
        if (str_starts_with($base, '.env.') || str_starts_with($base, 'dockerfile.')) {
            return str_starts_with($base, '.env.') ? 'dotenv' : 'dockerfile';
        }
        $ext = pathinfo($base, \PATHINFO_EXTENSION);

        return self::BY_EXTENSION[$ext] ?? null;
    }
}
