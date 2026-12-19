<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\StarMicronics\Image;

use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageFile;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageUrl;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageWidth;
use LauLamanApps\ReceiptPrinter\StarMicronics\Image\ImageFetcher;
use LauLamanApps\ReceiptPrinter\StarMicronics\Image\ImageRasterizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ImageRasterizerTest extends TestCase
{
    private ImageRasterizer $rasterizer;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        $this->rasterizer = new ImageRasterizer();
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
    }

    /** @param callable(\GdImage): void $draw */
    private function createPng(int $width, int $height, callable $draw): string
    {
        $file = tempnam(sys_get_temp_dir(), 'rasterizer') . '.png';
        $this->tempFiles[] = $file;

        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 255, 255, 255));
        $draw($image);
        imagepng($image, $file);

        return $file;
    }

    #[Test]
    public function itEncodesTheRasterHeader(): void
    {
        $file = $this->createPng(16, 4, fn($i) => null);

        $result = $this->rasterizer->rasterize(new ImageFile($file, 16, 4), 384);

        // ESC GS S m=1 | xL=2 xH=0 (16 dots = 2 bytes) | yL=4 yH=0 | n=0
        $this->assertSame("\x1B\x1D\x53\x01\x02\x00\x04\x00\x00", substr($result, 0, 9));
        $this->assertSame(9 + 2 * 4, strlen($result));
    }

    #[Test]
    public function itEncodesBlackAsSetBitsWithBit7Leftmost(): void
    {
        // Left half black, right half white on a 8x1 image
        $file = $this->createPng(8, 1, function ($image): void {
            imagefilledrectangle($image, 0, 0, 3, 0, (int) imagecolorallocate($image, 0, 0, 0));
        });

        $result = $this->rasterizer->rasterize(new ImageFile($file, 8, 1), 384);

        $this->assertSame("\xF0", substr($result, 9));
    }

    #[Test]
    public function itScalesTheImageWithTheScaleFactor(): void
    {
        $file = $this->createPng(8, 8, fn($i) => null);

        $result = $this->rasterizer->rasterize(new ImageFile($file, 8, 8, scale: 2), 384);

        // 16 dots wide = 2 bytes, 16 rows
        $this->assertSame("\x02\x00\x10\x00", substr($result, 4, 4));
    }

    #[Test]
    public function itDerivesHeightFromAspectRatioWhenHeightIsZero(): void
    {
        $file = $this->createPng(100, 50, fn($i) => null);

        $result = $this->rasterizer->rasterize(new ImageFile($file, 80, 0), 384);

        // 80 dots = 10 bytes wide, 40 rows keeps the 2:1 aspect ratio
        $this->assertSame("\x0A\x00\x28\x00", substr($result, 4, 4));
    }

    #[Test]
    public function itClampsTheWidthToThePrintableArea(): void
    {
        $file = $this->createPng(100, 100, fn($i) => null);

        $result = $this->rasterizer->rasterize(new ImageFile($file, 1000, 1000), 384);

        // Clamped to 384 dots = 48 bytes; height scales down proportionally
        $this->assertSame("\x30\x00\x80\x01", substr($result, 4, 4));
    }

    #[Test]
    public function itThrowsForAMissingFile(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/not found/');

        $this->rasterizer->rasterize(new ImageFile('/nope/missing.png', 8, 8), 384);
    }

    #[Test]
    public function itThrowsForACorruptFile(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'rasterizer') . '.png';
        $this->tempFiles[] = $file;
        file_put_contents($file, 'not an image');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Unsupported or corrupt/');

        $this->rasterizer->rasterize(new ImageFile($file, 8, 8), 384);
    }

    #[Test]
    public function itThrowsForAnInvalidScale(): void
    {
        $file = $this->createPng(8, 8, fn($i) => null);

        $this->expectException(\InvalidArgumentException::class);

        $this->rasterizer->rasterize(new ImageFile($file, 8, 8, scale: 0), 384);
    }

    #[Test]
    public function itTreatsTransparencyAsWhite(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'rasterizer') . '.png';
        $this->tempFiles[] = $file;

        $image = imagecreatetruecolor(8, 1);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, (int) imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagepng($image, $file);

        $result = $this->rasterizer->rasterize(new ImageFile($file, 8, 1), 384);

        $this->assertSame("\x00", substr($result, 9));
    }

    private function withDownload(string $contents): ImageRasterizer
    {
        $fetcher = $this->createStub(ImageFetcher::class);
        $fetcher->method('fetch')->willReturn($contents);

        return new ImageRasterizer($fetcher);
    }

    /** @return array{0: int, 1: int} width in bytes and height in dots */
    private static function rasterSize(string $raster): array
    {
        return array_values((array) unpack('vwidth/vheight', substr($raster, 4, 4)));
    }

    #[Test]
    #[DataProvider('urlWidthProvider')]
    public function itSizesAnImageFromAUrl(?ImageWidth $width, ?ImageWidth $minWidth, array $expected): void
    {
        $png = (string) file_get_contents($this->createPng(80, 40, static fn () => null));

        $raster = $this->withDownload($png)->rasterizeUrl(new ImageUrl('https://example.com/a.png', $width, $minWidth), 384, 203);

        self::assertSame($expected, self::rasterSize($raster));
    }

    public static function urlWidthProvider(): iterable
    {
        yield 'dot for dot' => [null, null, [10, 40]];
        yield 'dots' => [ImageWidth::dots(160), null, [20, 80]];
        yield 'percentage' => [ImageWidth::percent(50), null, [24, 96]];
        yield 'millimetres' => [ImageWidth::millimetres(25.4), null, [26, 102]];
        yield 'minimum wins' => [ImageWidth::percent(10), ImageWidth::percent(100), [48, 192]];
        yield 'never wider than the paper' => [ImageWidth::percent(300), null, [48, 192]];
    }

    #[Test]
    public function itPrintsADataUrlWithoutAFetcher(): void
    {
        $png = (string) file_get_contents($this->createPng(8, 8, static fn () => null));

        $raster = $this->rasterizer->rasterizeUrl(new ImageUrl('data:image/png;base64,' . base64_encode($png)), 384, 203);

        self::assertSame([1, 8], self::rasterSize($raster));
    }

    #[Test]
    public function itDoesNotDownloadUnlessEnabled(): void
    {
        $this->expectExceptionMessage('is not enabled');

        $this->rasterizer->rasterizeUrl(new ImageUrl('https://example.com/a.png'), 384, 203);
    }

    #[Test]
    public function itRejectsADownloadThatIsNotAnImage(): void
    {
        $this->expectExceptionMessage('Not a PNG, JPEG, GIF, BMP or WebP image: https://example.com/a.png');

        $this->withDownload('<html></html>')->rasterizeUrl(new ImageUrl('https://example.com/a.png?token=secret'), 384, 203);
    }

    #[Test]
    public function itRejectsHugeDimensionsBeforeDecoding(): void
    {
        $header = 'IHDR' . pack('NNCCCCC', 50000, 50000, 8, 2, 0, 0, 0);
        $png = "\x89PNG\r\n\x1a\n" . pack('N', 13) . $header . pack('N', crc32($header));

        $this->expectExceptionMessage('too large (50000x50000)');

        $this->withDownload($png)->rasterizeUrl(new ImageUrl('https://example.com/a.png'), 384, 203);
    }

    #[Test]
    public function itRejectsAnImageThatUsesMetresOfPaper(): void
    {
        $png = (string) file_get_contents($this->createPng(1, 100, static fn () => null));

        $this->expectExceptionMessage('too long on paper');

        $this->withDownload($png)->rasterizeUrl(new ImageUrl('https://example.com/a.png', ImageWidth::percent(100)), 384, 203);
    }
}
