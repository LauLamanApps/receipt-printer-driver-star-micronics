<?php

declare(strict_types=1);

namespace Tests\Integration\LauLamanApps\ReceiptPrinter\StarMicronics;

use LauLamanApps\ReceiptPrinter\Application\PrinterFactory;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageWidth;
use LauLamanApps\ReceiptPrinter\Domain\Contract\PrinterTransportInterface;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\Receipt;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[RequiresPhpExtension('gd')]
final class DataUrlPrintingIntegrationTest extends TestCase
{
    private static function image(string $type = 'png'): string
    {
        $image = imagecreatetruecolor(64, 32);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 255, 255, 255));
        imagefilledrectangle($image, 8, 4, 39, 27, (int) imagecolorallocate($image, 0, 0, 0));
        ob_start();
        match ($type) {
            'png' => imagepng($image),
            'jpeg' => imagejpeg($image, null, 100),
            'gif' => imagegif($image),
            'bmp' => imagebmp($image),
        };

        return (string) ob_get_clean();
    }

    private static function print(Receipt $receipt): string
    {
        $transport = new class implements PrinterTransportInterface {
            public string $data = '';

            public function write(string $data): void
            {
                $this->data .= $data;
            }
        };
        $factory = new PrinterFactory((new PrinterDriverFactory())->create());
        $factory->transport($factory->settings('mC-Print2', PaperWidth::SMALL), $transport)->print($receipt);

        return $transport->data;
    }

    public static function typeProvider(): iterable
    {
        foreach (['png', 'jpeg', 'gif', 'bmp'] as $type) {
            yield $type => [$type];
        }
    }

    #[Test]
    #[DataProvider('typeProvider')]
    public function aDataUrlPrintsTheSameAsTheFile(string $type): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'data-url');
        file_put_contents($file, self::image($type));

        try {
            $fromFile = self::print(ReceiptBuilder::create()->imageFile($file, 64, 0)->build());
        } finally {
            unlink($file);
        }
        $url = "data:image/{$type};base64,".base64_encode(self::image($type));

        // 8 bytes per row, 32 rows
        $this->assertStringContainsString("\x1B\x1D\x53\x01\x08\x00\x20\x00\x00", $fromFile);
        $this->assertSame($fromFile, self::print(ReceiptBuilder::create()->imageUrl($url)->build()));
    }

    #[Test]
    public function aDataUrlIsScaled(): void
    {
        $url = 'data:image/png;base64,'.base64_encode(self::image());

        // 128 dots are 16 bytes per row; the height follows
        $this->assertStringContainsString(
            "\x1B\x1D\x53\x01\x10\x00\x40\x00\x00",
            self::print(ReceiptBuilder::create()->imageUrl($url, ImageWidth::millimetres(16))->build())
        );
    }

    #[Test]
    #[DataProvider('invalidProvider')]
    public function itRefusesInvalidData(string $url, string $message): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage($message);

        self::print(ReceiptBuilder::create()->imageUrl($url)->build());
    }

    public static function invalidProvider(): iterable
    {
        yield 'not base64' => ['data:image/png,abc', 'not base64 encoded'];
        yield 'broken base64' => ['data:image/png;base64,a*b', 'not base64 encoded'];
        yield 'no data' => ['data:image/png;base64', 'not base64 encoded'];
        yield 'not an image' => ['data:image/png;base64,'.base64_encode('hello'), 'Not a PNG'];
        yield 'SVG' => ['data:image/svg+xml;base64,'.base64_encode('<svg/>'), 'Not a PNG'];
    }
}
