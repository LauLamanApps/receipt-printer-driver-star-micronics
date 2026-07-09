<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command;

use LauLamanApps\ReceiptPrinter\Domain\Command\Action\Cut;
use LauLamanApps\ReceiptPrinter\Domain\Command\Action\Feed;
use LauLamanApps\ReceiptPrinter\Domain\Command\Action\OpenDrawer;
use LauLamanApps\ReceiptPrinter\Domain\Command\Action\PrintDensity;
use LauLamanApps\ReceiptPrinter\Domain\Command\Action\PrintSpeed;
use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PrinterSpeed;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettingsInterface;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\Command\ActionDriver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ActionDriverTest extends TestCase
{
    private ActionDriver $driver;
    private PrinterSettingsInterface $settings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->driver = new ActionDriver();
        $this->settings = $this->createMock(PrinterSettingsInterface::Class);
    }

    #[Test]
    public function itTransformsFeed(): void
    {
        $feed = new Feed(3);
        $result = $this->driver->encode($feed, fn($c) => '', fn($t) => $t, $this->settings);
        $this->assertSame("\n\n\n", $result);
    }

    #[Test]
    public function itTransformsFullCut(): void
    {
        $cut = new Cut(partial: false, feed: false);
        $result = $this->driver->encode($cut, fn($c) => '', fn($t) => $t, $this->settings);
        $this->assertSame("\x1B\x64\x02", $result);
    }

    #[Test]
    public function itTransformsPartialCutWithFeed(): void
    {
        $cut = new Cut(partial: true, feed: true);
        $result = $this->driver->encode($cut, fn($c) => '', fn($t) => $t, $this->settings);
        $this->assertSame(str_repeat("\n", 4) . "\x1B\x64\x03", $result);
    }

    #[Test]
    public function itTransformsOpenDrawer(): void
    {
        $drawer = new OpenDrawer();
        $result = $this->driver->encode($drawer, fn($c) => '', fn($t) => $t, $this->settings);
        $this->assertSame("\x07", $result);
    }

    #[Test]
    #[DataProvider('printDensityProvider')]
    public function itTransformsPrintDensity(int $input, string $expected): void
    {
        $density = new PrintDensity($input);
        $result = $this->driver->encode($density, fn($c) => '', fn($t) => $t, $this->settings);
        $this->assertSame($expected, $result);
    }

    public static function printDensityProvider(): array
    {
        return [
            [-5, "\x1B\x1E\x64\x00"],
            [-4, "\x1B\x1E\x64\x00"],
            [-3, "\x1B\x1E\x64\x00"],
            [-2, "\x1B\x1E\x64\x01"],
            [-1, "\x1B\x1E\x64\x02"],
            [0, "\x1B\x1E\x64\x03"],
            [1, "\x1B\x1E\x64\x04"],
            [2, "\x1B\x1E\x64\x05"],
            [3, "\x1B\x1E\x64\x06"],
            [4, "\x1B\x1E\x64\x06"],
            [5, "\x1B\x1E\x64\x06"],
            [6, "\x1B\x1E\x64\x06"],
            [7, "\x1B\x1E\x64\x06"],
            [8, "\x1B\x1E\x64\x06"],
            [9, "\x1B\x1E\x64\x06"],
            [10, "\x1B\x1E\x64\x06"],
        ];
    }

    #[Test]
    #[DataProvider('printSpeedProvider')]
    public function itTransformsPrintSpeed(PrinterSpeed $speedEnum, string $expected): void
    {
        $speed = new PrintSpeed($speedEnum);
        $result = $this->driver->encode($speed, fn($c) => '', fn($t) => $t, $this->settings);
        $this->assertSame($expected, $result);
    }

    public static function printSpeedProvider(): array
    {
        return [
            [PrinterSpeed::LOW, "\x1B\x1E\x72\x00"],
            [PrinterSpeed::MEDIUM, "\x1B\x1E\x72\x01"],
            [PrinterSpeed::HIGH, "\x1B\x1E\x72\x02"],
        ];
    }

    #[Test]
    public function itThrowsForUnsupportedCommand(): void
    {
        $this->expectException(\LogicException::class);

        $unsupported = $this->createMock(Command::class);
        $this->driver->encode($unsupported, fn($c) => '', fn($t) => $t, $this->settings);
    }

}