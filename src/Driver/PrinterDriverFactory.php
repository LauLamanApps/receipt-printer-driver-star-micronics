<?php

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Driver;

use LauLamanApps\ReceiptPrinter\StarMicronics\Normalizer\TextNormalizer;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\ActionDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\DrawDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\LayoutDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\SettingsDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\SoundDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\StyleDriver;

class PrinterDriverFactory
{
    public function create(): PrinterDriver
    {
        return new PrinterDriver(
            new TextNormalizer(),
            new SettingsDriver(),
            new LayoutDriver(),
            new StyleDriver(),
            new DrawDriver(),
            new ActionDriver(),
            new SoundDriver(),
        );
    }
}