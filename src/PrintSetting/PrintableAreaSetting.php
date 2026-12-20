<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting;

use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\CurrentFont;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;

final class PrintableAreaSetting implements PrintableAreaSettingInterface
{
    public function __construct(
        public ?int $divider = 1,
    ) {
    }

    /** Characters taken by the margins around the content that is being encoded */
    private int $marginChars = 0;

    public function setMarginChars(int $marginChars): void
    {
        $this->marginChars = $marginChars;
    }

    /** The printer ignores margins that leave less than 36 mm to print on */
    public function getMinimumCharsPerLine(PrinterSettingsInterface $printerSettings): int
    {
        return (int) ceil(36 / 25.4 * $printerSettings->dpi->value / $this->getCharWidthDots($printerSettings));
    }

    public function getCharsPerLine(PrinterSettingsInterface $printerSettings): int
    {
        $charsPerLine = $this->getPrintableWidthDots($printerSettings) / $this->getCharWidthDots($printerSettings);

        return (int)floor($charsPerLine / $this->divider);
    }

    public function getPrintableWidthDots(PrinterSettingsInterface $printerSettings): int
    {
        $paperWidthDots = $printerSettings->paperWidth->getInches() * $printerSettings->dpi->value;

        $usableWidthDots = $paperWidthDots
            - $printerSettings->margin->dots // left
            - $printerSettings->margin->dots; // right

        if ($this->marginChars > 0) {
            $usableWidthDots -= $this->marginChars * $this->getCharWidthDots($printerSettings);
        }

        return (int)floor($usableWidthDots);
    }

    private function getCharWidthDots(PrinterSettingsInterface $printerSettings): int
    {
        $currentFont = $printerSettings->getPrintSetting(CurrentFont::class);

        return $printerSettings->getSupportedFont($currentFont->font)->characterSize->width;
    }
}