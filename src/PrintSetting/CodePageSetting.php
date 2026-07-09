<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting;

use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Enum\CodePage;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;

final readonly class CodePageSetting implements PrintSetting, Command
{
    public function __construct(
        public CodePage $codePage = CodePage::CP_858,
    ) {
    }
}
