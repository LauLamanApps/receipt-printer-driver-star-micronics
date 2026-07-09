<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command;

use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Barcode;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Column;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\GS1DataBarExpanded;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageFile;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Logo;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Pdf417;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\QRCode;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Separator;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Space;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Text;
use LauLamanApps\ReceiptPrinter\Domain\Enum\BarcodeType;
use LauLamanApps\ReceiptPrinter\Domain\Enum\QRCodeErrorCorrection;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\DrawDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSetting;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSettingInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DrawDriverTest extends TestCase
{
    private DrawDriver $driver;
    private PrinterSettingsInterface $settings;
    private PrintableAreaSettingInterface $printableArea;

    protected function setUp(): void
    {
        parent::setUp();

        $this->driver = new DrawDriver();

        $this->printableArea = $this->createMock(PrintableAreaSettingInterface::class);
        $this->printableArea->method('getCharsPerLine')->willReturn(10);

        $this->settings = $this->createMock(PrinterSettingsInterface::class);
        $this->settings
            ->method('getPrintSetting')
            ->with(PrintableAreaSetting::class)
            ->willReturn($this->printableArea);
    }

    #[Test]
    public function itSupportsDrawCommands(): void
    {
        $this->assertTrue($this->driver->supports(new Text('x')));
    }

    #[Test]
    public function itTransformsSpace(): void
    {
        $result = $this->driver->encode(
            new Space(3),
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );

        $this->assertSame('   ', $result);
    }

    #[Test]
    public function itTransformsTextViaNormalizer(): void
    {
        $result = $this->driver->encode(
            new Text('hello'),
            fn($c) => '',
            fn($t) => strtoupper($t),
            $this->settings
        );

        $this->assertSame('HELLO', $result);
    }

    #[Test]
    public function itTransformsSeparator(): void
    {
        $result = $this->driver->encode(
            new Separator('-'),
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );

        $this->assertSame("----------\n", $result);
    }

    #[Test]
    public function itTransformsColumnSimple(): void
    {
        $column = new Column(
            left: [new Text('A')],
            right: [new Text('B')],
            spacer: ' ',
            indent: 0
        );

        $result = $this->driver->encode(
            $column,
            fn($c) => $c instanceof Text ? $c->value : '',
            fn($t) => $t,
            $this->settings
        );

        $this->assertSame("A        B\n", $result);
    }

    #[Test]
    public function itPrintsLogo(): void
    {
        $result = $this->driver->encode(
            new Logo(5),
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );

        $this->assertSame("\x1B\x1C\x70\x05\x00", $result);
    }

    #[Test]
    public function itThrowsForInvalidLogoNumber(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->driver->encode(
            new Logo(0),
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );
    }

    #[Test]
    public function itTransformsImageFileToRasterGraphics(): void
    {
        $this->printableArea->method('getPrintableWidthDots')->willReturn(384);

        $file = tempnam(sys_get_temp_dir(), 'img') . '.png';
        $image = imagecreatetruecolor(8, 2);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 0, 0, 0));
        imagepng($image, $file);
        imagedestroy($image);

        try {
            $result = $this->driver->encode(
                new ImageFile($file, 8, 2),
                fn($c) => '',
                fn($t) => $t,
                $this->settings
            );
        } finally {
            unlink($file);
        }

        // ESC GS S m=1, 1 byte wide, 2 dots high, n=0, all-black rows
        $this->assertSame("\x1B\x1D\x53\x01\x01\x00\x02\x00\x00\xFF\xFF", $result);
    }

    #[Test]
    public function itThrowsForMissingImageFile(): void
    {
        $this->printableArea->method('getPrintableWidthDots')->willReturn(384);

        $this->expectException(\RuntimeException::class);

        $this->driver->encode(
            new ImageFile('/nonexistent/x.png', 100, 100),
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );
    }

    #[Test]
    #[DataProvider('barcodeProvider')]
    public function itTransformsBarcode(BarcodeType $type, string $expectedTypeByte): void
    {
        $barcode = new Barcode('123', $type, 2, 50, true);

        $result = $this->driver->encode(
            $barcode,
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );

        $this->assertStringStartsWith("\x1B\x62" . $expectedTypeByte, $result);
        $this->assertStringEndsWith("\x1E\n", $result);
    }

    public static function barcodeProvider(): array
    {
        return [
            [BarcodeType::UPC_E, "\x00"],
            [BarcodeType::UPC_A, "\x01"],
            [BarcodeType::EAN8, "\x02"],
            [BarcodeType::EAN13, "\x03"],
            [BarcodeType::CODE39, "\x04"],
            [BarcodeType::ITF, "\x05"],
            [BarcodeType::CODE128, "\x06"],
            [BarcodeType::CODE93, "\x07"],
        ];
    }

    #[Test]
    public function itTransformsQrCode(): void
    {
        $qr = new QRCode('HELLO', 3, QRCodeErrorCorrection::MEDIUM);

        $result = $this->driver->encode(
            $qr,
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );

        $this->assertStringContainsString("\x1B\x1D\x79\x50\n", $result);
    }

    #[Test]
    public function itTransformsPdf417(): void
    {
        $pdf = new Pdf417('ABC', 0, 2, 2, 1, 1, 2);

        $result = $this->driver->encode(
            $pdf,
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );

        $this->assertStringEndsWith("\x1B\x1D\x78\x50\n", $result);
    }

    #[Test]
    public function itThrowsForInvalidPdfLength(): void
    {
        $this->expectException(\LogicException::class);

        $this->driver->encode(
            new Pdf417('', 0, 1, 1, 1, 1, 1),
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );
    }

    #[Test]
    public function itTransformsGs1Expanded(): void
    {
        $gs1 = new GS1DataBarExpanded('1234');

        $result = $this->driver->encode(
            $gs1,
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );

        $this->assertStringEndsWith("\n", $result);
    }

    #[Test]
    public function itThrowsForInvalidGs1Length(): void
    {
        $this->expectException(\LogicException::class);

        $this->driver->encode(
            new GS1DataBarExpanded('A'),
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );
    }

    #[Test]
    public function itThrowsForUnsupportedCommand(): void
    {
        $this->expectException(\LogicException::class);

        $unsupported = $this->createMock(Command::class);

        $this->driver->encode(
            $unsupported,
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );
    }
}
