<?php

declare(strict_types=1);

namespace LauLaman\ReceiptPrinter\StarMicronics\PrintSetting;

use LauLaman\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;
use LauLaman\ReceiptPrinter\Domain\PrinterSettingsInterface;

interface PrintableAreaSettingInterface extends PrintSetting
{
    public function getCharsPerLine(PrinterSettingsInterface $printerSettings): int;

    public function getPrintableWidthDots(PrinterSettingsInterface $printerSettings): int;
}