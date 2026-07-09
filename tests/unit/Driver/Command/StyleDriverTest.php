<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command;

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
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\StyleDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSetting;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StyleDriverTest extends TestCase
{
    private StyleDriver $driver;
    private PrinterSettingsInterface $settings;
    private CurrentFont $currentFont;
    private PrintableAreaSetting $printableArea;

    protected function setUp(): void
    {
        parent::setUp();

        $this->driver = new StyleDriver();

        $this->currentFont = new CurrentFont(FontType::A);
        $this->printableArea = new PrintableAreaSetting();

        $this->settings = $this->createMock(PrinterSettingsInterface::class);
        $this->settings
            ->method('getPrintSetting')
            ->willReturnMap([
                [CurrentFont::class, $this->currentFont],
                [PrintableAreaSetting::class, $this->printableArea],
            ]);
    }

    #[Test]
    public function itSupportsStyleCommands(): void
    {
        $this->assertTrue($this->driver->supports($this->createMock(StyleCommand::class)));
    }

    // ---------------- BOLD ----------------
    #[Test]
    public function itTransformsBold(): void
    {
        $bold = new Bold();

        $result = $this->driver->encode($bold, fn($c) => 'X', fn($t) => $t, $this->settings);

        $this->assertSame("\x1B\x45X\x1B\x46", $result);
    }

    // ---------------- INVERT ----------------
    #[Test]
    public function itTransformsInvert(): void
    {
        $invert = new Invert();

        $result = $this->driver->encode($invert, fn($c) => 'Y', fn($t) => $t, $this->settings);

        $this->assertSame("\x0FY\x12", $result);
    }

    // ---------------- NEGATIVE ----------------
    #[Test]
    public function itTransformsNegative(): void
    {
        $neg = new Negative();

        $result = $this->driver->encode($neg, fn($c) => 'Z', fn($t) => $t, $this->settings);

        $this->assertSame("\x1B\x34Z\x1B\x35", $result);
    }

    // ---------------- UNDERLINE ----------------
    #[Test]
    public function itTransformsUnderline(): void
    {
        $ul = new Underline();

        $result = $this->driver->encode($ul, fn($c) => 'U', fn($t) => $t, $this->settings);

        $this->assertSame("\x1B\x2D\x01U\x1B\x2D\x00", $result);
    }

    // ---------------- UPPERLINE ----------------
    #[Test]
    public function itTransformsUpperline(): void
    {
        $ul = new Upperline();

        $result = $this->driver->encode($ul, fn($c) => 'V', fn($t) => $t, $this->settings);

        $this->assertSame("\x1B\x5F\x01V\x1B\x5F\x00", $result);
    }

    // ---------------- ALIGN ----------------
    #[Test]
    #[DataProvider('alignProvider')]
    public function itTransformsAlign(Alignment $alignment, string $expectedPrefix): void
    {
        $align = new Align($alignment);

        $result = $this->driver->encode($align, fn($c) => 'A', fn($t) => $t, $this->settings);

        $this->assertSame($expectedPrefix . 'A' . "\x1B\x1D\x61\x00", $result);
    }

    public static function alignProvider(): array
    {
        return [
            [Alignment::LEFT, "\x1B\x1D\x61\x00"],
            [Alignment::CENTER, "\x1B\x1D\x61\x01"],
            [Alignment::RIGHT, "\x1B\x1D\x61\x02"],
        ];
    }

    // ---------------- FONT ----------------
    #[Test]
    #[DataProvider('fontProvider')]
    public function itTransformsFont(FontType $fontType, int $expectedByte): void
    {
        $font = new Font($fontType);

        $result = $this->driver->encode($font, fn($c) => 'F', fn($t) => $t, $this->settings);

        $this->assertSame("\x1B\x1E\x46" . chr($expectedByte) . 'F' . "\x1B\x1E\x46\x00", $result);
    }

    public static function fontProvider(): array
    {
        return [
            [FontType::A, 0],
            [FontType::B, 1],
            [FontType::C, 2],
        ];
    }

    // ---------------- MAGNIFY ----------------
    #[Test]
    #[DataProvider('magnifyProvider')]
    public function itTransformsMagnify(int $width, ?int $height): void
    {
        $mag = new Magnify(width: $width, height: $height);

        $result = $this->driver->encode($mag, fn($c) => 'M', fn($t) => $t, $this->settings);

        $w = max(1, min(6, $width)) - 1;
        $h = $height !== null ? max(1, min(6, $height)) - 1 : $w;

        $expected = "\x1B\x69" . chr($w) . chr($w)
            . "\x1B\x68" . chr($h)
            . 'M'
            . "\x1B\x69\x00\x00"
            . "\x1B\x68\x00";

        $this->assertSame($expected, $result);
        $this->assertSame(1, $this->printableArea->divider, 'Divider should be restored after encode');
    }

    public static function magnifyProvider(): array
    {
        return [
            [1, null],
            [3, null],
            [3, 2],
            [7, 7],
            [0, 0],
        ];
    }

    // ---------------- UNSUPPORTED ----------------
    #[Test]
    public function itThrowsForUnsupportedCommand(): void
    {
        $this->expectException(\LogicException::class);

        $unsupported = $this->createMock(Command::class);

        $this->driver->encode($unsupported, fn($c) => '', fn($t) => $t, $this->settings);
    }
}
