<?php

declare(strict_types=1);

namespace Termstrap\Image;

/**
 * Resolves an image source (e.g. remote URL) to a local file path
 * without performing synchronous network I/O during rendering.
 */
interface ImageResolverInterface
{
    /**
     * Returns a local file path, or null if the image cannot be resolved offline.
     */
    public function resolve(string $src): ?string;
}
