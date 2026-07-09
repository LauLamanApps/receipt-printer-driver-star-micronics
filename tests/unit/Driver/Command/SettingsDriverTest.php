<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command;

use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Command\Style\Bold;
use LauLamanApps\ReceiptPrinter\Domain\Enum\CodePage;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\SettingsDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\CodePageSetting;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SettingsDriverTest extends TestCase
{
    private SettingsDriver $driver;
    private PrinterSettingsInterface $settings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->driver = new SettingsDriver();
        $this->settings = $this->createMock(PrinterSettingsInterface::class);
    }

    #[Test]
    public function itSupportsPrintSettingCommands(): void
    {
        $command = new class() implements PrintSetting, Command {};

        $this->assertTrue($this->driver->supports($command));
    }

    #[Test]
    #[DataProvider('codePageProvider')]
    public function itEncodesCodePageSetting(CodePage $codePage, int $expectedByte): void
    {
        $command = new CodePageSetting($codePage);

        $result = $this->driver->encode(
            $command,
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );

        $this->assertSame("\x1B\x1D\x74" . chr($expectedByte), $result);
    }

    public static function codePageProvider(): array
    {
        return [
            [CodePage::DEFAULT, 0],
            [CodePage::CP_437, 1],
            [CodePage::KATAKANA, 2],
            [CodePage::CP_858, 4],
            [CodePage::CP_852, 5],
            [CodePage::CP_860, 6],
            [CodePage::CP_861, 7],
            [CodePage::CP_863, 8],
            [CodePage::CP_865, 9],
            [CodePage::CP_866, 10],
            [CodePage::CP_855, 11],
            [CodePage::CP_857, 12],
            [CodePage::CP_862, 13],
            [CodePage::CP_864, 14],
            [CodePage::CP_737, 15],
            [CodePage::CP_851, 16],
            [CodePage::CP_869, 17],
            [CodePage::CP_928, 18],
            [CodePage::CP_772, 19],
            [CodePage::CP_774, 20],
            [CodePage::CP_874, 21],
            [CodePage::CP_1252, 32],
            [CodePage::CP_1250, 33],
            [CodePage::CP_1251, 34],
            [CodePage::CP_3840, 64],
            [CodePage::CP_3841, 65],
            [CodePage::CP_3843, 66],
            [CodePage::CP_3844, 67],
            [CodePage::CP_3845, 68],
            [CodePage::CP_3846, 69],
            [CodePage::CP_3847, 70],
            [CodePage::CP_3848, 71],
            [CodePage::CP_1001, 72],
            [CodePage::CP_2001, 73],
            [CodePage::CP_3001, 74],
            [CodePage::CP_3002, 75],
            [CodePage::CP_3011, 76],
            [CodePage::CP_3012, 77],
            [CodePage::CP_3021, 78],
            [CodePage::CP_3041, 79],
            [CodePage::THAI_CC_42, 96],
            [CodePage::THAI_CC_11, 97],
            [CodePage::THAI_CC_13, 98],
            [CodePage::THAI_CC_18, 102],
            [CodePage::USER_DEFINED, 255],
        ];
    }

    #[Test]
    public function itThrowsForUnsupportedPrintSetting(): void
    {
        $this->expectException(\LogicException::class);

        $unsupported = new Bold();

        $this->driver->encode(
            $unsupported,
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );
    }
}
