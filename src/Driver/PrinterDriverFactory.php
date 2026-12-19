<?php

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Driver;

use LauLamanApps\ReceiptPrinter\StarMicronics\Image\ImageFetcher;
use LauLamanApps\ReceiptPrinter\StarMicronics\Image\ImageRasterizer;
use LauLamanApps\ReceiptPrinter\StarMicronics\Normalizer\TextNormalizer;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\ActionDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\DrawDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\LayoutDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\SettingsDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\SoundDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\StyleDriver;

class PrinterDriverFactory
{
    /** @param ImageFetcher|null $imageFetcher allows printing images from a http(s) URL */
    public function create(?ImageFetcher $imageFetcher = null): PrinterDriver
    {
        return new PrinterDriver(
            new TextNormalizer(),
            new SettingsDriver(),
            new LayoutDriver(),
            new StyleDriver(),
            new DrawDriver(new ImageRasterizer($imageFetcher)),
            new ActionDriver(),
            new SoundDriver(),
        );
    }
}