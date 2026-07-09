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

    public function getCharsPerLine(PrinterSettingsInterface $printerSettings): int
    {
        $currentFont = $printerSettings->getPrintSetting(CurrentFont::class);
        $supportedFont =  $printerSettings->getSupportedFont($currentFont->font);

        $charWidthDots = $supportedFont->characterSize->width;

        $charsPerLine = $this->getPrintableWidthDots($printerSettings) / $charWidthDots;

        return (int)floor($charsPerLine / $this->divider);
    }

    public function getPrintableWidthDots(PrinterSettingsInterface $printerSettings): int
    {
        $paperWidthDots = $printerSettings->paperWidth->getInches() * $printerSettings->dpi->value;

        $usableWidthDots = $paperWidthDots
            - $printerSettings->margin->dots // left
            - $printerSettings->margin->dots; // right

        return (int)floor($usableWidthDots);
    }
}