<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$finder = (new Finder())
    ->in([__DIR__ . "/src", __DIR__ . "/tests"])
    ->name("*.php");

return (new Config())
    ->setRiskyAllowed(true)
    ->setUnsupportedPhpVersionAllowed(true)
    ->setFinder($finder)
    ->setCacheFile("var/cache/.php-cs-fixer.cache")
    ->setRules([
        "@PER-CS2x0" => true,
        "declare_strict_types" => true,
        "no_unused_imports" => true,
        "ordered_imports" => ["sort_algorithm" => "alpha"],
        "trailing_comma_in_multiline" => ["elements" => ["arrays", "arguments", "parameters"]],
        "single_quote" => true,
    ]);
