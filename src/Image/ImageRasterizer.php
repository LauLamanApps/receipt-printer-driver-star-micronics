<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Image;

use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageFile;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageUrl;
use LauLamanApps\ReceiptPrinter\Domain\Contract\ImageFetcherInterface;

/**
 * Converts images into StarPRNT raster graphics data.
 *
 * Uses "ESC GS S m xL xH yL yH n [d1...dk]" (StarPRNT Command Specifications
 * Rev. 4.01, "Print raster graphics data"): m=1 selects monochrome (1 bit per
 * dot), n=0 prints black. Each row is (xL + xH * 256) bytes wide, bit 7 is the
 * leftmost dot and a set bit prints black. The row width may not exceed 128
 * bytes (1024 dots).
 */
final readonly class ImageRasterizer
{
    private const MAX_WIDTH_BYTES = 128;
    private const MAX_HEIGHT_DOTS = 65535;

    /** Limits for images from a URL, which may come from anyone. */
    private const URL_IMAGE_TYPES = [\IMAGETYPE_PNG, \IMAGETYPE_JPEG, \IMAGETYPE_GIF, \IMAGETYPE_BMP, \IMAGETYPE_WEBP];
    private const URL_MAX_PIXELS = 16_000_000;
    private const URL_MAX_HEIGHT_DOTS = 4000;

    /** @param ImageFetcherInterface|null $fetcher without it, only data URLs can be printed */
    public function __construct(
        private ?ImageFetcherInterface $fetcher = null,
    ) {
    }

    public function rasterize(ImageFile $command, int $maxWidthDots): string
    {
        $this->assertGdIsInstalled();
        $image = $this->loadImage($command->filePath);

        [$width, $height] = $this->targetSize($command, $image, $maxWidthDots);

        return $this->encode($image, $width, $height);
    }

    public function rasterizeUrl(ImageUrl $command, int $maxWidthDots, int $dpi): string
    {
        $this->assertGdIsInstalled();
        $isData = strncasecmp($command->url, 'data:', 5) === 0;
        $name = $isData ? 'data URL' : (string) strtok($command->url, '?');
        $contents = $isData ? $this->decodeDataUrl($command->url) : $this->download($command->url);

        // Check the dimensions before decoding: a tiny file can hold a huge image.
        $info = @getimagesizefromstring($contents);
        if ($info === false || !\in_array($info[2], self::URL_IMAGE_TYPES, true)) {
            throw new \RuntimeException("Not a PNG, JPEG, GIF, BMP or WebP image: {$name}");
        }
        [$sourceWidth, $sourceHeight] = $info;
        if ($sourceWidth < 1 || $sourceHeight < 1 || $sourceWidth * $sourceHeight > self::URL_MAX_PIXELS) {
            throw new \RuntimeException("Image dimensions are too large ({$sourceWidth}x{$sourceHeight}): {$name}");
        }

        $maxWidth = $this->maxWidth($maxWidthDots);
        $width = max(
            $command->width?->toDots($maxWidth, $dpi) ?? $sourceWidth,
            $command->minWidth?->toDots($maxWidth, $dpi) ?? 1
        );
        $width = min($width, $maxWidth);
        $height = max(1, (int) round($width * $sourceHeight / $sourceWidth));
        if ($height > self::URL_MAX_HEIGHT_DOTS) {
            throw new \RuntimeException("Image would be too long on paper ({$height} dots): {$name}");
        }

        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            throw new \RuntimeException("Unsupported or corrupt image: {$name}");
        }

        return $this->encode($image, $width, $height);
    }

    private function assertGdIsInstalled(): void
    {
        if (!\function_exists('imagecreatefromstring')) {
            throw new \RuntimeException('The GD extension (ext-gd) is required to print images.');
        }
    }

    private function download(string $url): string
    {
        if ($this->fetcher === null) {
            throw new \RuntimeException(
                'Printing images from a URL is not enabled. Pass an ImageFetcherInterface, e.g. HttpImageFetcher, to PrinterDriverFactory::create().'
            );
        }

        return $this->fetcher->fetch($url);
    }

    private function decodeDataUrl(string $url): string
    {
        $parts = explode(',', substr($url, 5), 2);
        $contents = isset($parts[1]) && preg_match('/;base64$/Di', $parts[0]) === 1
            ? base64_decode(rawurldecode($parts[1]), true)
            : false;

        return $contents !== false ? $contents : throw new \RuntimeException('Image data URL is not base64 encoded.');
    }

    private function maxWidth(int $maxWidthDots): int
    {
        // Rows consist of whole bytes: rounding up would exceed the print head.
        return min(max(1, intdiv($maxWidthDots, 8)), self::MAX_WIDTH_BYTES) * 8;
    }

    private function loadImage(string $filePath): \GdImage
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new \RuntimeException("Image file not found or not readable: {$filePath}");
        }

        $image = @imagecreatefromstring((string) file_get_contents($filePath));
        if ($image === false) {
            throw new \RuntimeException("Unsupported or corrupt image file: {$filePath}");
        }

        return $image;
    }

    /** @return array{0: int, 1: int} */
    private function targetSize(ImageFile $command, \GdImage $image, int $maxWidthDots): array
    {
        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);

        $scale = $command->scale ?? 1;
        if ($scale < 1) {
            throw new \InvalidArgumentException("Image scale must be >= 1, got {$scale}");
        }

        $width = ($command->width > 0 ? $command->width : $sourceWidth) * $scale;
        $height = ($command->height > 0 ? $command->height : 0) * $scale;

        // Keep the source aspect ratio when no height was requested.
        if ($height === 0) {
            $height = (int) round($width * $sourceHeight / $sourceWidth);
        }

        $maxWidth = $this->maxWidth($maxWidthDots);
        if ($width > $maxWidth) {
            $height = (int) round($height * $maxWidth / $width);
            $width = $maxWidth;
        }

        $height = max(1, min($height, self::MAX_HEIGHT_DOTS));

        return [$width, max(1, $height)];
    }

    private function encode(\GdImage $source, int $width, int $height): string
    {
        $widthBytes = intdiv($width + 7, 8);

        // ESC GS S m xL xH yL yH n [d1...dk]
        return "\x1B\x1D\x53\x01"
            . \chr($widthBytes & 0xFF)
            . \chr(($widthBytes >> 8) & 0xFF)
            . \chr($height & 0xFF)
            . \chr(($height >> 8) & 0xFF)
            . "\x00"
            . $this->toMonochrome($source, $width, $height);
    }

    /**
     * Resamples onto a white canvas and reduces to 1 bit per dot using
     * Floyd–Steinberg dithering. Works row by row to keep memory use low.
     */
    private function toMonochrome(\GdImage $source, int $width, int $height): string
    {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, true);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        $widthBytes = intdiv($width + 7, 8);
        $data = '';
        $gray = $this->luminance($canvas, 0, $width);

        for ($y = 0; $y < $height; $y++) {
            $next = $y + 1 < $height ? $this->luminance($canvas, $y + 1, $width) : null;
            $rowBytes = array_fill(0, $widthBytes, 0);

            for ($x = 0; $x < $width; $x++) {
                $old = $gray[$x];
                $black = $old < 128;
                if ($black) {
                    $rowBytes[$x >> 3] |= 0x80 >> ($x & 7);
                }

                $error = $old - ($black ? 0 : 255);
                if ($x + 1 < $width) {
                    $gray[$x + 1] += $error * 7 / 16;
                }
                if ($next !== null) {
                    if ($x > 0) {
                        $next[$x - 1] += $error * 3 / 16;
                    }
                    $next[$x] += $error * 5 / 16;
                    if ($x + 1 < $width) {
                        $next[$x + 1] += $error * 1 / 16;
                    }
                }
            }

            $data .= pack('C*', ...$rowBytes);
            $gray = $next ?? [];
        }

        return $data;
    }

    /** @return list<float> */
    private function luminance(\GdImage $canvas, int $y, int $width): array
    {
        $row = [];
        for ($x = 0; $x < $width; $x++) {
            $rgb = imagecolorat($canvas, $x, $y);
            $row[] = 0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF);
        }

        return $row;
    }
}
