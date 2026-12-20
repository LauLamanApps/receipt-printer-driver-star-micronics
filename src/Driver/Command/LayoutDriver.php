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
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSettingInterface;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\CommandDriver;

final readonly class LayoutDriver implements CommandDriver
{
    public function supports(Command $command): bool
    {
        return $command instanceof LayoutCommand || $command instanceof Margin;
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
        /** @var PrintableAreaSettingInterface $printableArea */
        $printableArea = $printerSettings->getPrintSetting(PrintableAreaSetting::class);

        $fullWidth = $printableArea->getCharsPerLine($printerSettings);
        $minimumWidth = $printableArea instanceof PrintableAreaSetting
            ? min($fullWidth, $printableArea->getMinimumCharsPerLine($printerSettings))
            : 1;

        $left = max(0, min($fullWidth - $minimumWidth, $margin->left ?? 0));
        $right = max(0, min($fullWidth - $minimumWidth - $left, $margin->right ?? 0));

        // ESC l: the left margin. ESC Q: the position of the right margin, also counted from the left edge.
        $mode = $margin->left !== null ? "\x1B\x6C" . \chr($left) : '';
        $mode .= $margin->right !== null ? "\x1B\x51" . \chr($fullWidth - $right) : '';
        $reset = "\x1B\x6C\x00\x1B\x51" . \chr($fullWidth);

        if (!$printableArea instanceof PrintableAreaSetting) {
            return $mode . $transformChildren($margin) . $reset;
        }

        // Separators, columns and images have to fit between the margins
        $printableArea->setMarginChars($left + $right);

        try {
            return $mode . $transformChildren($margin) . $reset;
        } finally {
            $printableArea->setMarginChars(0);
        }
    }
}
