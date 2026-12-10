<?php

declare(strict_types=1);

namespace Termstrap\Image;

use GdImage;
use RuntimeException;
use Throwable;

final class ImageLoader
{
    /**
     * @return array{image: GdImage, isAnimated: bool, frameCount: int}
     */
    public static function load(
        string $src,
        ?string $rootPath = null,
        int $timeoutSeconds = 10,
        int $maxBytes = 5_242_880,
        ?ImageResolverInterface $resolver = null,
        bool $allowNetwork = true,
        int $maxPixelWidth = 0,
    ): array {
        $src = trim($src);
        if ($src === '') {
            throw new RuntimeException('Empty image source');
        }

        if ($resolver !== null) {
            $resolved = $resolver->resolve($src);
            if ($resolved !== null && $resolved !== '') {
                $src = $resolved;
            }
        }

        $data = null;
        if (str_starts_with($src, 'http://') || str_starts_with($src, 'https://')) {
            if (!$allowNetwork) {
                throw new RuntimeException("Network image loading disabled for {$src}");
            }
            $ctx = stream_context_create([
                'http' => [
                    'timeout' => max(1, $timeoutSeconds),
                    'follow_location' => 1,
                    'max_redirects' => 5,
                    'user_agent' => 'termstrap/1.0',
                ],
            ]);
            $stream = @fopen($src, 'rb', false, $ctx);
            if ($stream === false) {
                throw new RuntimeException("Failed to fetch image: {$src}");
            }
            try {
                $meta = stream_get_meta_data($stream);
                $headers = $meta['wrapper_data'] ?? [];
                if (is_array($headers)) {
                    foreach ($headers as $header) {
                        if (!is_string($header)) {
                            continue;
                        }
                        $low = strtolower($header);
                        if (str_starts_with($low, 'content-type:') && (str_contains($low, 'svg') || str_contains($low, 'text/html'))) {
                            throw new RuntimeException("Unsupported remote image content-type for {$src}");
                        }
                        if (str_starts_with($low, 'content-length:')) {
                            $len = (int) trim(substr($header, 15));
                            if ($len > $maxBytes) {
                                throw new RuntimeException("Remote image exceeds max bytes ({$len} > {$maxBytes}): {$src}");
                            }
                        }
                    }
                }
                $data = @stream_get_contents($stream, $maxBytes + 1);
            } finally {
                @fclose($stream);
            }
            if ($data === false || $data === '') {
                throw new RuntimeException("Failed to read remote image: {$src}");
            }
            if (strlen($data) > $maxBytes) {
                throw new RuntimeException("Remote image exceeds max bytes ({$maxBytes}): {$src}");
            }
        } else {
            $path = $src;
            if ($rootPath !== null && $rootPath !== '' && !str_starts_with($path, '/')) {
                $path = rtrim($rootPath, '/') . '/' . $path;
            }
            if (!file_exists($path)) {
                throw new RuntimeException("Image file not found: {$path}");
            }
            $data = @file_get_contents($path);
            if ($data === false) {
                throw new RuntimeException("Failed to read image file: {$path}");
            }
        }

        if (str_contains(strtolower(substr($data, 0, 256)), '<svg') || str_ends_with(strtolower($src), '.svg')) {
            throw new RuntimeException("SVG images are not supported: {$src}");
        }

        // Check if animated GIF
        $isAnimated = false;
        $frameCount = 1;
        if (str_starts_with($data, 'GIF87a') || str_starts_with($data, 'GIF89a')) {
            // Count Graphics Control Extension blocks
            $gceCount = substr_count($data, "\x00\x21\xF9\x04");
            if ($gceCount > 1) {
                $isAnimated = true;
                $frameCount = $gceCount;
            }
        }

        try {
            $im = @imagecreatefromstring($data);
            if ($im === false) {
                throw new RuntimeException("Failed to decode image from {$src}");
            }
            imagealphablending($im, false);
            imagesavealpha($im, true);
            if ($maxPixelWidth > 0) {
                $im = ImageScaler::capWidth($im, $maxPixelWidth);
            }

            return [
                'image' => $im,
                'isAnimated' => $isAnimated,
                'frameCount' => $frameCount,
            ];
        } catch (Throwable $e) {
            throw new RuntimeException('Failed to decode image: ' . $e->getMessage(), 0, $e);
        }
    }
}
