<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting;

use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSetting;
use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\CurrentFont;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSettings;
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
