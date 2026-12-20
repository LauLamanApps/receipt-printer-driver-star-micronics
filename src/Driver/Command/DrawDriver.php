<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command;

use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Command\ContainerCommand;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Barcode;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Column;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\DrawCommand;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\GS1DataBarExpanded;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageFile;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\ImageUrl;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Logo;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Pdf417;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\QRCode;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Separator;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Space;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Text;
use LauLamanApps\ReceiptPrinter\Domain\Enum\BarcodeType;
use LauLamanApps\ReceiptPrinter\Domain\Enum\QRCodeErrorCorrection;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLamanApps\ReceiptPrinter\StarMicronics\Image\ImageRasterizer;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSetting;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSettingInterface;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\CommandDriver;

final readonly class DrawDriver implements CommandDriver
{
    public function __construct(
        private ImageRasterizer $imageRasterizer = new ImageRasterizer(),
    ) {
    }

    public function supports(Command $command): bool
    {
        return $command instanceof DrawCommand;
    }

    public function encode(
        Command $command,
        callable $transformChildren,
        callable $normalizeText,
        PrinterSettingsInterface $printerSettings
    ): string {
        /** @var PrintableAreaSettingInterface $printableAreaSetting */
        $printableAreaSetting = $printerSettings->getPrintSetting(PrintableAreaSetting::class);

        return match (true) {
            $command instanceof Space => str_repeat("\x20", $command->count),
            $command instanceof Text => $normalizeText($command->value),
            $command instanceof Separator => str_repeat($command->char, $printableAreaSetting->getCharsPerLine($printerSettings))."\n",
            $command instanceof Column => $this->twoColumns($command, $transformChildren, $normalizeText, $printerSettings),
            $command instanceof Logo => $this->logo($command),
            $command instanceof ImageFile => $this->imageFile($command, $printableAreaSetting, $printerSettings),
            $command instanceof ImageUrl => $this->imageRasterizer->rasterizeUrl(
                $command,
                $printableAreaSetting->getPrintableWidthDots($printerSettings),
                $printerSettings->dpi->value
            ),
            $command instanceof Barcode => $this->barcode($command),
            $command instanceof QRCode => $this->qrCode($command),
            $command instanceof Pdf417 => $this->pdf417($command),
            $command instanceof GS1DataBarExpanded => $this->gs1DataBarExpanded($command),
            default => throw new \LogicException('Unsupported barcode command ' . $command::class),
        };
    }

    private function twoColumns(Column $command, callable $transformChildren, callable $normalizeText, PrinterSettingsInterface $printerSettings): string
    {
        /** @var PrintableAreaSetting $printableAreaSetting */
        $printableAreaSetting = $printerSettings->getPrintSetting(PrintableAreaSetting::class);

        $effectiveWidth = $printableAreaSetting->getCharsPerLine($printerSettings);
        $minPadding = 2;
        $wrapIndent = 2;

        // --- Handle indent ---
        $indentChars = (int) ceil($command->indent / 12);
        $effectiveWidth = max(1, $effectiveWidth - $indentChars);
        $indentPrefix = str_repeat(' ', $indentChars);

        $leftText  = implode('', array_map(fn($c) => $this->flattenText($c), $command->left));

        $leftOutput  = str_replace("\n", '', implode('', array_map($transformChildren, $command->left)));
        $rightOutput = str_replace("\n", '', implode('', array_map($transformChildren, $command->right)));

        $rightLen = mb_strwidth($rightOutput);

        // --- No left column ---
        if ($command->left === [] || $leftOutput === '') {
            $padding = max($minPadding, $effectiveWidth - $rightLen);
            return $indentPrefix . str_repeat($command->spacer, $padding) . $rightOutput;
        }

        $maxLeftWidth = max(1, $effectiveWidth - $rightLen - $minPadding);

        // --- Use the short text when the full one does not fit on the line ---
        if ($command->short && mb_strwidth($leftText) > $maxLeftWidth) {
            $leftText = implode('', array_map(fn($c) => $this->flattenText($c), $command->short));
        }

        // --- Wrap by terminal width ---
        $leftLines = $this->wrapTextByWidth($leftText, $maxLeftWidth);

        $output = '';
        foreach ($leftLines as $i => $line) {
            $lineWidth = mb_strwidth($line);
            $line = $normalizeText($line);

            if ($i === 0) {
                $padding = max($minPadding, $effectiveWidth - $rightLen - $lineWidth);
                $output .= $indentPrefix
                    . $line
                    . str_repeat($command->spacer, $padding)
                    . $rightOutput
                    . "\n";
            } else {
                $output .= $indentPrefix
                    . str_repeat(' ', $wrapIndent)
                    . $line
                    . "\n";
            }

            $rightOutput = '';
            $rightLen = 0;
        }

        return $output;
    }

    private function wrapTextByWidth(string $text, int $maxWidth): array
    {
        $lines = [];
        $currentLine = '';

        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($chars as $char) {
            if (mb_strwidth($currentLine . $char) <= $maxWidth) {
                $currentLine .= $char;
            } else {
                $lines[] = $currentLine;
                $currentLine = $char;
            }
        }

        if ($currentLine !== '') {
            $lines[] = $currentLine;
        }

        return $lines;
    }

    private function flattenText(Command $command): string
    {
        return match (true) {
            $command instanceof Text => $command->value,
            $command instanceof Column => $this->flattenText($command->left) . $this->flattenText($command->right),
            $command instanceof ContainerCommand => implode('', array_map(fn($c) => $this->flattenText($c), $command->children())),
            default => '',
        };
    }

    public function logo(Logo $command): string
    {
        $logoNumber = (int) $command->number;
        if ($logoNumber < 1 || $logoNumber > 255) {
            throw new \InvalidArgumentException("Logo number must be 1–255, got {$logoNumber}");
        }

        // ESC FS p n m (1B 1C 70 n m)
        $nByte = \chr($logoNumber);
        $mByte = \chr(0); // normal size
        return "\x1B\x1C\x70" . $nByte . $mByte;
    }

    private function imageFile(
        ImageFile $command,
        PrintableAreaSettingInterface $printableAreaSetting,
        PrinterSettingsInterface $printerSettings
    ): string {
        return $this->imageRasterizer->rasterize(
            $command,
            $printableAreaSetting->getPrintableWidthDots($printerSettings)
        );
    }

    private function barcode(Barcode $command): string
    {
        $type = match($command->type) {
            BarcodeType::UPC_E => 0,
            BarcodeType::UPC_A => 1,
            BarcodeType::EAN8 => 2,
            BarcodeType::EAN13 => 3,
            BarcodeType::CODE39 => 4,
            BarcodeType::ITF => 5,
            BarcodeType::CODE128 => 6,
            BarcodeType::CODE93 => 7,
        };

        return "\x1B\x62"
            . \chr($type)
            . \chr($command->hri ? 2 : 0)
            . \chr(max(1, min(8, $command->width)))
            . \chr(max(1, min(255, $command->height)))
            . $command->data
            . "\x1E\n";
    }

    private function qrCode(QRCode $command): string
    {
        $size = max(1, min(8, $command->size));

        $ec = match ($command->errorCorrection) {
            QRCodeErrorCorrection::LOW      => 0,
            QRCodeErrorCorrection::MEDIUM   => 1,
            QRCodeErrorCorrection::QUARTILE => 2,
            QRCodeErrorCorrection::HIGH     => 3,
        };

        $dataLen = \strlen($command->data);
        $nL = $dataLen & 0xFF;
        $nH = ($dataLen >> 8) & 0xFF;

        $seq = '';

        // Set QR model = Model 2
        $seq .= "\x1B\x1D\x79\x53\x30\x02";

        // Set error correction
        $seq .= "\x1B\x1D\x79\x53\x31" . \chr($ec);

        // Set cell size
        $seq .= "\x1B\x1D\x79\x53\x32" . \chr($size);

        // Set data (AUTO, m = 0)
        $seq .= "\x1B\x1D\x79\x44\x31\x00"
            . \chr($nL)
            . \chr($nH)
            . $command->data;

        // Print QR
        $seq .= "\x1B\x1D\x79\x50\n";

        return $seq;
    }

    private function pdf417(Pdf417 $command): string
    {
        $len = \strlen($command->data);
        if ($len < 1 || $len > 1024) {
            throw new \LogicException('PDF417 data length must be 1–1024 bytes');
        }

        $nL = $len & 0xFF;
        $nH = ($len >> 8) & 0xFF;

        $seq = '';

        // ESC GS x S 0 n p1 p2 — size
        $seq .= "\x1B\x1D\x78\x53\x30"
            . \chr($command->sizeMode)
            . \chr($command->verticalWeight)
            . \chr($command->horizontalWeight);

        // ESC GS x S 1 n — ECC
        $seq .= "\x1B\x1D\x78\x53\x31" . \chr($command->ecc);

        // ESC GS x S 2 n — module X size
        $seq .= "\x1B\x1D\x78\x53\x32" . \chr($command->moduleX);

        // ESC GS x S 3 n — aspect ratio
        $seq .= "\x1B\x1D\x78\x53\x33" . \chr($command->aspect);

        // ESC GS x D nL nH data
        $seq .= "\x1B\x1D\x78\x44"
            . \chr($nL)
            . \chr($nH)
            . $command->data;

        // ESC GS x P — print
        $seq .= "\x1B\x1D\x78\x50\n";

        return $seq;
    }

    private function gs1DataBarExpanded(GS1DataBarExpanded $command): string
    {
        $data = $command->data;
        $k = \strlen($data);
        if ($k < 2 || $k > 255) {
            throw new \LogicException('GS1 Expanded data length invalid (2–255 bytes)');
        }

        // Store data in symbol saving region (fn=80)
        $seq = $this->gsK(51, 80, "\x30\x4C" . $data, true);

        // Print the symbol (fn=81)
        $seq .= $this->gsK(51, 81, "\x30", true);


        return $seq . "\n";
    }

    private function gsK(int $cn, int $fn, string $params): string
    {
        $len = \strlen($params) + 2;

        $pL = $len & 0xFF;
        $pH = ($len >> 8) & 0xFF;

        return "\x1B\x1D\x28\x6B" . \chr($pL) . \chr($pH) . \chr($cn) . \chr($fn) . $params;
    }
}