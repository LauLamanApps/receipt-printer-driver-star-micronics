<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Normalizer;

use LauLamanApps\ReceiptPrinter\Domain\Contract\TextNormalizerInterface;
use LauLamanApps\ReceiptPrinter\Domain\Enum\CodePage;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\CodePageSetting;

final readonly class TextNormalizer implements TextNormalizerInterface
{
    public function normalize(string $text, PrinterSettingsInterface $printerSettings): string
    {
        /** @var ?CodePageSetting $codePageSetting */
        $codePageSetting = $printerSettings->getPrintSetting(CodePageSetting::class);

        return match($codePageSetting?->codePage) {
            CodePage::CP_858 => str_replace('€', "\xD5", $text),
            CodePage::CP_1252 => str_replace('€', "\x80", $text),
            default => str_replace('€', 'E', $text),
        };
    }
}