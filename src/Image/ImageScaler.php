<?php

declare(strict_types=1);

namespace Termstrap\Image;

use GdImage;

/**
 * Centralizes safe GD image downscaling with alpha preservation and PHP 8.5+ fallback.
 */
final class ImageScaler
{
    public static function scale(GdImage $img, int $targetW, int $targetH): GdImage
    {
        $origW = imagesx($img);
        $origH = imagesy($img);

        if ($targetW <= 0 || $targetH <= 0 || ($origW === $targetW && $origH === $targetH)) {
            return $img;
        }

        $scaled = @imagescale($img, $targetW, $targetH, IMG_BICUBIC);
        if ($scaled === false) {
            $scaled = imagecreatetruecolor($targetW, $targetH);
            if ($scaled === false) {
                return $img;
            }
            imagealphablending($scaled, false);
            imagesavealpha($scaled, true);
            imagecopyresampled($scaled, $img, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
        }

        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);

        return $scaled;
    }

    /**
     * Downscales an image if its width exceeds $maxWidth, preserving aspect ratio.
     */
    public static function capWidth(GdImage $img, int $maxWidth): GdImage
    {
        if ($maxWidth <= 0) {
            return $img;
        }

        $origW = imagesx($img);
        $origH = imagesy($img);
        if ($origW <= $maxWidth || $origW <= 0) {
            return $img;
        }

        $targetH = (int) max(1, round($origH * ($maxWidth / $origW)));

        return self::scale($img, $maxWidth, $targetH);
    }
}
