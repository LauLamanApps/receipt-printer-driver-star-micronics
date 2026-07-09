<?php

declare(strict_types=1);

namespace Tests\Unit\LauLaman\ReceiptPrinter\StarMicronics\PrintSetting;

use LauLaman\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLaman\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLaman\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;
use LauLaman\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSetting;
use LauLaman\ReceiptPrinter\Domain\Enum\FontType;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\CurrentFont;
use LauLaman\ReceiptPrinter\Domain\PrinterSetting\PrintSettings;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PrintableAreaSettingTest extends TestCase
{
    #[Test]
    public function itCalculatesThePrintableWidthInDots(): void
    {
        $settings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);

        // 58mm = 2.2835in * 203dpi = 463 dots, minus 2 x 36 dots margin
        $this->assertSame(391, (new PrintableAreaSetting())->getPrintableWidthDots($settings));
    }

    #[Test]
    public function itCalculatesThePrintableWidthForLargePaper(): void
    {
        $settings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT3, PaperWidth::LARGE);

        // 80mm = 3.1496in * 203dpi = 639 dots, minus 2 x 30 dots margin
        $this->assertSame(579, (new PrintableAreaSetting())->getPrintableWidthDots($settings));
    }

    #[Test]
    public function itCalculatesCharsPerLineFromThePrintableWidth(): void
    {
        $settings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);
        $settings->setPrintSettings(new PrintSettings(new CurrentFont(FontType::A)));

        // 391 dots / 12 dots per Font A character = 32
        $this->assertSame(32, (new PrintableAreaSetting())->getCharsPerLine($settings));
    }

    #[Test]
    public function itAppliesTheDividerToCharsPerLine(): void
    {
        $settings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);
        $settings->setPrintSettings(new PrintSettings(new CurrentFont(FontType::A)));

        $this->assertSame(16, (new PrintableAreaSetting(divider: 2))->getCharsPerLine($settings));
    }
}
