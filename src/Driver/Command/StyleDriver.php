<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command;

use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Command\Layout\Align;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Bold;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Font;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Invert;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Magnify;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Negative;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\StyleCommand;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Underline;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Upperline;
use LauLamanApps\ReceiptPrinter\Domain\Enum\Alignment;
use LauLamanApps\ReceiptPrinter\Domain\Enum\FontType;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\CurrentFont;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSetting;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\CommandDriver;

final readonly class StyleDriver implements CommandDriver
{
    public function supports(Command $command): bool
    {
        return $command instanceof StyleCommand;
    }

    public function encode(
        Command $command,
        callable $transformChildren,
        callable $normalizeText,
        PrinterSettingsInterface $printerSettings
    ): string {
        return match (true) {
            $command instanceof Bold => "\x1B\x45" . $transformChildren($command) . "\x1B\x46",
            $command instanceof Font => $this->font($command, $transformChildren, $printerSettings),
            $command instanceof Invert => "\x0F" . $transformChildren($command) . "\x12",
            $command instanceof Magnify => $this->magnify($command, $transformChildren, $printerSettings),
            $command instanceof Negative => "\x1B\x34" . $transformChildren($command) . "\x1B\x35",
            $command instanceof Underline => "\x1B\x2D\x01" . $transformChildren($command) . "\x1B\x2D\x00",
            $command instanceof Upperline => "\x1B\x5F\x01" . $transformChildren($command) . "\x1B\x5F\x00",
            $command instanceof Align => $this->align($command, $transformChildren),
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


    private function magnify(Magnify $size, callable $transformChildren, PrinterSettingsInterface $printerSettings): string
    {
        /** @var PrintableAreaSetting $printableAreaSetting */
        $printableAreaSetting = $printerSettings->getPrintSetting(PrintableAreaSetting::class);

        $width = max(1, min(6, $size->width));
        if ($size->height !== null) {
            $height = max(1, min(6, $size->height));
        } else {
            $height = $width;
        }

        $oldDivider = $printableAreaSetting->divider;
        $printableAreaSetting->divider = $width;

        $commandWidth  = "\x1B\x69" . \chr($width - 1) . \chr($width - 1);
        $commandHeight = "\x1B\x68" . \chr($height - 1);

        $output = $commandWidth . $commandHeight
            . $transformChildren($size)
            . "\x1B\x69\x00\x00"
            . "\x1B\x68\x00";

        $printableAreaSetting->divider = $oldDivider;

        return $output;
    }

    private function font(Font $font, callable $transformChildren, PrinterSettingsInterface $printerSettings): string
    {
        /** @var CurrentFont $currentFont */
        $currentFont = $printerSettings->getPrintSetting(CurrentFont::class);

        $fontByte = match($font->type) {
            FontType::A => 0,
            FontType::B => 1,
            FontType::C => 2,
        };

        $oldFont = $currentFont->font;
        $currentFont->font = $font->type;

        $output = "\x1B\x1E\x46" . \chr($fontByte)
            . $transformChildren($font)
            . "\x1B\x1E\x46\x00";

        $currentFont->font = $oldFont;

        return $output;
    }
}
