<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Image;

use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageFile;

/**
 * Converts an image file into StarPRNT raster graphics data.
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

    public function rasterize(ImageFile $command, int $maxWidthDots): string
    {
        if (!\function_exists('imagecreatefromstring')) {
            throw new \RuntimeException('The GD extension (ext-gd) is required to print image files.');
        }

        $image = $this->loadImage($command->filePath);

        try {
            [$width, $height] = $this->targetSize($command, $image, $maxWidthDots);
            $pixels = $this->toMonochrome($image, $width, $height);
        } finally {
            imagedestroy($image);
        }

        return $this->encode($pixels, $width, $height);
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

        $maxWidth = min($maxWidthDots, self::MAX_WIDTH_BYTES * 8);
        if ($width > $maxWidth) {
            $height = (int) round($height * $maxWidth / $width);
            $width = $maxWidth;
        }

        $height = max(1, min($height, self::MAX_HEIGHT_DOTS));

        return [$width, max(1, $height)];
    }

    /**
     * Resamples onto a white canvas and reduces to 1-bit using
     * Floyd–Steinberg dithering.
     *
     * @return list<list<int>> rows of 0 (white) / 1 (black)
     */
    private function toMonochrome(\GdImage $source, int $width, int $height): array
    {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, true);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        // Luminance per pixel, then Floyd–Steinberg error diffusion.
        $gray = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($canvas, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $gray[$y][$x] = 0.299 * $r + 0.587 * $g + 0.114 * $b;
            }
        }
        imagedestroy($canvas);

        $pixels = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $old = $gray[$y][$x];
                $black = $old < 128;
                $pixels[$y][$x] = $black ? 1 : 0;

                $error = $old - ($black ? 0 : 255);
                if ($x + 1 < $width) {
                    $gray[$y][$x + 1] += $error * 7 / 16;
                }
                if ($y + 1 < $height) {
                    if ($x > 0) {
                        $gray[$y + 1][$x - 1] += $error * 3 / 16;
                    }
                    $gray[$y + 1][$x] += $error * 5 / 16;
                    if ($x + 1 < $width) {
                        $gray[$y + 1][$x + 1] += $error * 1 / 16;
                    }
                }
            }
        }

        return $pixels;
    }

    /** @param list<list<int>> $pixels */
    private function encode(array $pixels, int $width, int $height): string
    {
        $widthBytes = intdiv($width + 7, 8);

        $data = '';
        for ($y = 0; $y < $height; $y++) {
            $rowBytes = array_fill(0, $widthBytes, 0);
            for ($x = 0; $x < $width; $x++) {
                if ($pixels[$y][$x] === 1) {
                    $rowBytes[intdiv($x, 8)] |= 0x80 >> ($x % 8);
                }
            }
            $data .= pack('C*', ...$rowBytes);
        }

        // ESC GS S m xL xH yL yH n [d1...dk]
        return "\x1B\x1D\x53\x01"
            . \chr($widthBytes & 0xFF)
            . \chr(($widthBytes >> 8) & 0xFF)
            . \chr($height & 0xFF)
            . \chr(($height >> 8) & 0xFF)
            . "\x00"
            . $data;
    }
}
