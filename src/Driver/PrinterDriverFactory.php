<?php

namespace LauLaman\ReceiptPrinter\StarMicronics\Driver;

use LauLaman\ReceiptPrinter\StarMicronics\Normalizer\TextNormalizer;
use LauLaman\ReceiptPrinter\StarMicronics\Driver\Command\ActionDriver;
use LauLaman\ReceiptPrinter\StarMicronics\Driver\Command\DrawDriver;
use LauLaman\ReceiptPrinter\StarMicronics\Driver\Command\LayoutDriver;
use LauLaman\ReceiptPrinter\StarMicronics\Driver\Command\SettingsDriver;
use LauLaman\ReceiptPrinter\StarMicronics\Driver\Command\SoundDriver;
use LauLaman\ReceiptPrinter\StarMicronics\Driver\Command\StyleDriver;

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