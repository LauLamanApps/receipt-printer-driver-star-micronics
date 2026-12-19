<?php

declare(strict_types=1);

namespace Tests\Integration\LauLamanApps\ReceiptPrinter\StarMicronics;

use LauLamanApps\ReceiptPrinter\Application\Printer;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Integration\LauLamanApps\ReceiptPrinter\StarMicronics\Doubles\InMemoryTransport;

final class ImagePrintingIntegrationTest extends TestCase
{
    private string $imageFile;

    protected function setUp(): void
    {
        $this->imageFile = tempnam(sys_get_temp_dir(), 'receipt-image') . '.png';

        // 16x8: top half black, bottom half white
        $image = imagecreatetruecolor(16, 8);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 255, 255, 255));
        imagefilledrectangle($image, 0, 0, 15, 3, (int) imagecolorallocate($image, 0, 0, 0));
        imagepng($image, $this->imageFile);
    }

    protected function tearDown(): void
    {
        @unlink($this->imageFile);
    }

    #[Test]
    public function itPrintsAReceiptContainingAnImage(): void
    {
        $receipt = ReceiptBuilder::create()
            ->imageFile($this->imageFile, 16, 8)
            ->cut(partial: true)
            ->build();

        $settings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);
        $transport = new InMemoryTransport();

        $printer = new Printer($settings, (new PrinterDriverFactory())->create(), $transport);
        $printer->print($receipt);

        $bytes = $transport->getData();

        // ESC GS S m=1, 2 bytes/row, 8 rows, black
        $rasterHeader = "\x1B\x1D\x53\x01\x02\x00\x08\x00\x00";
        $this->assertStringContainsString($rasterHeader, $bytes);

        // 4 all-black rows followed by 4 all-white rows
        $data = substr($bytes, strpos($bytes, $rasterHeader) + strlen($rasterHeader), 16);
        $this->assertSame(str_repeat("\xFF", 8) . str_repeat("\x00", 8), $data);
    }

    #[Test]
    public function itScalesAFullWidthImageToThePrintHead(): void
    {
        $settings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);
        $transport = new InMemoryTransport();

        (new Printer($settings, (new PrinterDriverFactory())->create(), $transport))->print(
            ReceiptBuilder::create()->imageFile($this->imageFile, 1600, 800)->build()
        );

        // The mC-Print2 prints 48 mm: 384 dots, so 48 bytes per row. 192 rows keep the aspect ratio.
        $this->assertStringContainsString("\x1B\x1D\x53\x01\x30\x00\xC0\x00\x00", $transport->getData());
    }
}
