<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\Infrastructure\StarMicronics\Normalizer;

use LauLamanApps\ReceiptPrinter\Domain\Enum\CodePage;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSettings;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLamanApps\ReceiptPrinter\StarMicronics\Normalizer\TextNormalizer;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\CodePageSetting;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TextNormalizerTest extends TestCase
{
    private TextNormalizer $normalizer;

    private PrinterSettingsInterface $printerSettings;

    protected function setUp(): void
    {
        $this->normalizer = new TextNormalizer();

        $this->printerSettings = (new PrinterSettingsFactory())
            ->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);
    }

    #[Test]
    public function itReplacesEuroSignForCp858(): void
    {
        $settings = new PrintSettings();
        $settings->add(new CodePageSetting(CodePage::CP_858));
        $this->printerSettings->setPrintSettings($settings);

        $result = $this->normalizer->normalize('Price: €10', $this->printerSettings);

        $this->assertSame("Price: \xD510", $result);
    }

    #[Test]
    public function itReplacesEuroSignForCp1252(): void
    {
        $settings = new PrintSettings();
        $settings->add(new CodePageSetting(CodePage::CP_1252));
        $this->printerSettings->setPrintSettings($settings);

        $result = $this->normalizer->normalize('Price: €10', $this->printerSettings);

        $this->assertSame("Price: \x8010", $result);
    }

    #[Test]
    public function itFallsBackToLetterEWhenNoCodePageSettingIsPresent(): void
    {
        $this->printerSettings->setPrintSettings(new PrintSettings());

        $result = $this->normalizer->normalize('Price: €10', $this->printerSettings);

        $this->assertSame('Price: E10', $result);
    }

    #[Test]
    public function itFallsBackToLetterEForUnsupportedCodePages(): void
    {
        $settings = new PrintSettings();
        $settings->add(new CodePageSetting(CodePage::CP_437));
        $this->printerSettings->setPrintSettings($settings);

        $result = $this->normalizer->normalize('Price: €10', $this->printerSettings);

        $this->assertSame('Price: E10', $result);
    }
}
