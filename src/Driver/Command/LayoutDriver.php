<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command;

use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Margin;
use LauLamanApps\ReceiptPrinter\Domain\Command\Layout\Align;
use LauLamanApps\ReceiptPrinter\Domain\Command\Layout\LayoutCommand;
use LauLamanApps\ReceiptPrinter\Domain\Command\Layout\NewLine;
use LauLamanApps\ReceiptPrinter\Domain\Enum\Alignment;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSetting;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\CommandDriver;

final readonly class LayoutDriver implements CommandDriver
{
    public function supports(Command $command): bool
    {
        return $command instanceof LayoutCommand;
    }

    public function encode(
        Command $command,
        callable $transformChildren,
        callable $normalizeText,
        PrinterSettingsInterface $printerSettings
    ): string {
        return match (true) {
            $command instanceof Align => $this->align($command, $transformChildren),
            $command instanceof Margin => $this->margin($command, $transformChildren, $printerSettings),
            $command instanceof NewLine => "\x0A",
            default => throw new \LogicException('Unknown container ' . $command::class),
        };
    }

    private function align(Align $align, callable $transformChildren): string
    {
        $mode = match($align->mode) {
            Alignment::LEFT => "\x1B\x1D\x61\x00",
            Alignment::CENTER => "\x1B\x1D\x61\x01",
            Alignment::RIGHT => "\x1B\x1D\x61\x02",
        };
        return $mode . $transformChildren($align) . "\x1B\x1D\x61\x00";
    }

    private function margin(Margin $margin, callable $transformChildren, PrinterSettingsInterface $printerSettings): string
    {
        /** @var PrintableAreaSetting $paperWidthSetting */
        $paperWidthSetting =  $printerSettings->getPrintSetting(PrintableAreaSetting::class);

        $mode = '';

        // Set left margin
        if ($margin->left !== null) {
            $leftMargin = max(0, min(255, $margin->left));
            $mode .= "\x1B\x6C" . \chr($leftMargin);
        } else {
            $leftMargin = 0;
        }

        // Set print region (ESC Q sets the WIDTH of print region from left edge)
        if ($margin->right !== null) {
            // Calculate print region: total width - left margin - right margin
            $rightMargin = max(0, min(255, $margin->right));
            $printRegion = $paperWidthSetting->getCharsPerLine($printerSettings) - $leftMargin - $rightMargin;

            // Ensure minimum 36mm print region (roughly 18 chars on 57mm, 24 chars on 80mm)
            $minChars = $paperWidthSetting->getCharsPerLine($printerSettings);
            $printRegion = max($minChars, $printRegion);

            $mode .= "\x1B\x51" . \chr($printRegion);
        }

        // Apply margins, render content, then reset
        $content = $mode . $transformChildren($margin);

        // Reset margins
        $reset = "\x1B\x6C\x00"; // Reset left margin to 0
        $reset .= "\x1B\x51" . \chr($paperWidthSetting->getCharsPerLine($printerSettings)); // Reset print region to full width

        return $content . $reset;
    }
}