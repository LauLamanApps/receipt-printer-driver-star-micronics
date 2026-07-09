<?php

declare(strict_types=1);

namespace Tests\Unit\LauLaman\ReceiptPrinter\StarMicronics\Driver\Command;

use LauLaman\ReceiptPrinter\Domain\Command\Command;
use LauLaman\ReceiptPrinter\Domain\Command\Draw\Margin;
use LauLaman\ReceiptPrinter\Domain\Command\Layout\Align;
use LauLaman\ReceiptPrinter\Domain\Command\Layout\LayoutCommand;
use LauLaman\ReceiptPrinter\Domain\Command\Layout\NewLine;
use LauLaman\ReceiptPrinter\Domain\Enum\Alignment;
use LauLaman\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLaman\ReceiptPrinter\StarMicronics\Driver\Command\LayoutDriver;
use LauLaman\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSetting;
use LauLaman\ReceiptPrinter\StarMicronics\PrintSetting\PrintableAreaSettingInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LayoutDriverTest extends TestCase
{
    private LayoutDriver $driver;
    private PrinterSettingsInterface $settings;
    private PrintableAreaSettingInterface $printableArea;

    protected function setUp(): void
    {
        parent::setUp();

        $this->driver = new LayoutDriver();

        $this->printableArea = $this->createMock(PrintableAreaSettingInterface::class);
        $this->printableArea->method('getCharsPerLine')->willReturn(10);

        $this->settings = $this->createMock(PrinterSettingsInterface::class);
        $this->settings
            ->method('getPrintSetting')
            ->with(PrintableAreaSetting::class)
            ->willReturn($this->printableArea);
    }

    #[Test]
    public function itSupportsLayoutCommands(): void
    {
        $this->assertTrue($this->driver->supports($this->createMock(LayoutCommand::class)));
    }

    // ---------------- ALIGN ----------------

    #[Test]
    #[DataProvider('alignProvider')]
    public function itTransformsAlignment(Alignment $alignment, string $expectedPrefix): void
    {
        $align = new Align($alignment);

        $result = $this->driver->encode(
            $align,
            fn($c) => 'X',
            fn($t) => $t,
            $this->settings
        );

        $this->assertSame($expectedPrefix . 'X' . "\x1B\x1D\x61\x00", $result);
    }

    public static function alignProvider(): array
    {
        return [
            [Alignment::LEFT,   "\x1B\x1D\x61\x00"],
            [Alignment::CENTER, "\x1B\x1D\x61\x01"],
            [Alignment::RIGHT,  "\x1B\x1D\x61\x02"],
        ];
    }

    // ---------------- NEWLINE ----------------

    #[Test]
    public function itTransformsNewLine(): void
    {
        $result = $this->driver->encode(
            new NewLine(),
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );

        $this->assertSame("\x0A", $result);
    }

    // ---------------- MARGIN ----------------

    #[Test]
    public function itAppliesLeftMarginOnly(): void
    {
        $margin = new Margin(left: 5, right: null);

        $result = $this->driver->encode(
            $margin,
            fn($c) => 'A',
            fn($t) => $t,
            $this->settings
        );

        $this->assertStringStartsWith("\x1B\x6C\x05A", $result);
        $this->assertStringContainsString("\x1B\x6C\x00", $result); // reset
    }

    #[Test]
    public function itAppliesLeftAndRightMargin(): void
    {
        $margin = new Margin(left: 5, right: 5);

        $result = $this->driver->encode(
            $margin,
            fn($c) => 'B',
            fn($t) => $t,
            $this->settings
        );

        $this->assertStringStartsWith("\x1B\x6C\x05", $result);
        $this->assertStringContainsString("\x1B\x51", $result);
        $this->assertStringEndsWith("\x1B\x6C\x00\x1B\x51" . chr(
                $this->printableArea->getCharsPerLine($this->settings)
            ), $result);
    }

    #[Test]
    public function itClampsMargins(): void
    {
        $margin = new Margin(left: 999, right: -10);

        $result = $this->driver->encode(
            $margin,
            fn($c) => 'X',
            fn($t) => $t,
            $this->settings
        );

        $this->assertStringStartsWith("\x1B\x6C\xFF", $result); // 255 clamp
    }

    // ---------------- UNSUPPORTED ----------------

    #[Test]
    public function itThrowsForUnsupportedCommand(): void
    {
        $this->expectException(\LogicException::class);

        $unsupported = $this->createMock(Command::class);

        $this->driver->encode(
            $unsupported,
            fn($c) => '',
            fn($t) => $t,
            $this->settings
        );
    }
}
