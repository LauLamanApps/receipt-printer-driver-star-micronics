<?php

declare(strict_types=1);

namespace Tests\Integration\LauLamanApps\ReceiptPrinter\StarMicronics;

use LauLamanApps\ReceiptPrinter\Application\Printer;
use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Column;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Margin;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Separator;
use LauLamanApps\ReceiptPrinter\Domain\Command\Draw\Text;
use LauLamanApps\ReceiptPrinter\Domain\Enum\CodePage;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;
use LauLamanApps\ReceiptPrinter\Domain\Receipt;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\CodePageSetting;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Integration\LauLamanApps\ReceiptPrinter\StarMicronics\Doubles\InMemoryTransport;

/** Small paper has 32 characters of font A on a line. */
final class ReceiptLayoutTest extends TestCase
{
    private const RESET_MARGINS = "\x1B\x6C\x00\x1B\x51\x20";

    #[Test]
    public function itPrintsBetweenTheMargins(): void
    {
        $separator = new Separator();

        self::assertSame(
            "\x1B\x6C\x02\x1B\x51\x1D" . str_repeat('-', 27) . "\n" . self::RESET_MARGINS . str_repeat('-', 32) . "\n",
            $this->print([], new Margin(2, 3, $separator), $separator)
        );
    }

    #[Test]
    public function itLeavesThirtySixMillimetresToPrintOn(): void
    {
        self::assertSame(
            "\x1B\x6C\x08\x1B\x51\x20" . str_repeat('-', 24) . "\n" . self::RESET_MARGINS,
            $this->print([], new Margin(20, 20, new Separator()))
        );
    }

    #[Test]
    public function itUsesTheShortTextWhenTheLeftTextDoesNotFit(): void
    {
        $short = [new Text('Item 1')];
        $price = [new Text('1.00')];

        self::assertSame(
            'Item 1' . str_repeat(' ', 22) . "1.00\n",
            $this->print([], new Column([new Text('This is a description of Item One')], $price, $short))
        );
        self::assertSame(
            'Fits' . str_repeat(' ', 24) . "1.00\n",
            $this->print([], new Column([new Text('Fits')], $price, $short))
        );
    }

    #[Test]
    public function itSelectsACodePageForTheEuroSign(): void
    {
        self::assertSame("\x1B\x1D\x74\x04\xD5 5", $this->print([], new Text('€ 5')));
        self::assertSame('5', $this->print([], new Text('5')));
        self::assertSame("\x1B\x1D\x74\x20\x80 5", $this->print([new CodePageSetting(CodePage::CP_1252)], new Text('€ 5')));
    }

    #[Test]
    public function itConvertsTheEuroSignInBothColumns(): void
    {
        self::assertSame(
            "\x1B\x1D\x74\x04\xD5 5 off" . str_repeat(' ', 23) . "\xD55\n",
            $this->print([], new Column([new Text('€ 5 off')], [new Text('€5')]))
        );
    }

    /** @param PrintSetting[] $settings */
    private function print(array $settings, Command ...$commands): string
    {
        $transport = new InMemoryTransport();
        $printer = new Printer(
            (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL),
            (new PrinterDriverFactory())->create(),
            $transport
        );
        $printer->print(new Receipt($settings, $commands));

        return $transport->getData();
    }
}
