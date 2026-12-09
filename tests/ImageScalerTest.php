<?php

declare(strict_types=1);

namespace Termstrap\Tests;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Termstrap\Image\ImageLoader;
use Termstrap\Image\ImageResolverInterface;
use Termstrap\Image\ImageScaler;

final class ImageScalerTest extends TestCase
{
    public function testScaleAndCapWidth(): void
    {
        $img = imagecreatetruecolor(800, 400);
        self::assertNotFalse($img);

        $capped = ImageScaler::capWidth($img, 384);
        self::assertSame(384, imagesx($capped));
        self::assertSame(192, imagesy($capped));

        $unchanged = ImageScaler::capWidth($capped, 500);
        self::assertSame(384, imagesx($unchanged));
    }

    public function testOfflineModeBlocksNetworkWithoutResolver(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Network image loading disabled');
        ImageLoader::load('https://example.com/test.png', allowNetwork: false);
    }

    public function testResolverResolvesRemoteUrlToLocalFile(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'ts_img_');
        self::assertIsString($tmp);
        $im = imagecreatetruecolor(100, 50);
        self::assertNotFalse($im);
        imagepng($im, $tmp);

        $resolver = new class ($tmp) implements ImageResolverInterface {
            public function __construct(private string $path) {}

            public function resolve(string $src): ?string
            {
                return str_starts_with($src, 'https://') ? $this->path : null;
            }
        };

        try {
            $loaded = ImageLoader::load(
                'https://example.com/remote.png',
                resolver: $resolver,
                allowNetwork: false,
                maxPixelWidth: 50,
            );
            self::assertSame(50, imagesx($loaded['image']));
            self::assertSame(25, imagesy($loaded['image']));

            $rendered = \Termstrap\Termstrap::toAnsi(
                '<img src="https://example.com/remote.png" alt="Remote">',
                [
                    'width' => 40,
                    'image_resolver' => $resolver,
                    'allow_network' => false,
                    'max_pixel_width' => 50,
                    'image_mode' => 'auto',
                ],
            );
            self::assertStringNotContainsString('[Remote]', $rendered);
        } finally {
            @unlink($tmp);
        }
    }
}
