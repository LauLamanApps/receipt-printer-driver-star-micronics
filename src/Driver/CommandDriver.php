<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Driver;

use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;

interface CommandDriver
{
    public function supports(Command $command): bool;

    /**
     * @param Command $command
     * @param callable $transformChildren A callable to transform nested commands: fn(ContainerCommand $command): string
     * @param callable $normalizeText A callable to transform normalize text based on the current printer settings: fn(string $text): string
     * @param PrinterSettingsInterface $printerSettings An object containing all print settings
     */
    public function encode(
        Command $command,
        callable $transformChildren,
        callable $normalizeText,
        PrinterSettingsInterface $printerSettings,
    ): string;
}
