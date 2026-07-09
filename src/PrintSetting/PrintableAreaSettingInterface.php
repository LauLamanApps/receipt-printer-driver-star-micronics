<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting;

use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;

interface PrintableAreaSettingInterface extends PrintSetting
{
    public function getCharsPerLine(PrinterSettingsInterface $printerSettings): int;

    public function getPrintableWidthDots(PrinterSettingsInterface $printerSettings): int;
}