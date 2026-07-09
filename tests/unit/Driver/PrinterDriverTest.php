<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\StarMicronics\Driver;

use LauLamanApps\ReceiptPrinter\Domain\Command\Command;
use LauLamanApps\ReceiptPrinter\Domain\Command\ContainerCommand;
use LauLamanApps\ReceiptPrinter\Domain\Contract\TextNormalizerInterface;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSetting\PrintSetting;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSetting\PrintSettings;
use LauLamanApps\ReceiptPrinter\Domain\PrinterSettings;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\CommandDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PrinterDriverTest extends TestCase
{
    #[Test]
    public function itSupportsStarMcPrintModels(): void
    {
        $driver = new PrinterDriver($this->createMock(TextNormalizerInterface::class));

        foreach (PrinterModel::cases() as $model) {
            $this->assertTrue($driver->supports($model));
        }
    }

    #[Test]
    public function itDelegatesToFirstSupportingSubTransformer(): void
    {
        $command = $this->createMock(Command::class);

        $settings = new PrintSettings();
        $dummySetting = $this->createMock(PrintSetting::class);
        $settings->add($dummySetting);

        $first = $this->createMock(CommandDriver::class);
        $second = $this->createMock(CommandDriver::class);

        $first->method('supports')->willReturn(false);
        $second->method('supports')->willReturn(true);
        $second->expects($this->once())
            ->method('encode')
            ->willReturn('OK');

        $printerDriver = new PrinterDriver(
            $this->createMock(TextNormalizerInterface::class),
            $first,
            $second
        );

        $printerSettings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);

        //-- We need to set the settings for the print
        $printerSettings->setPrintSettings($settings);

        $result = $printerDriver->encode($printerSettings, $command);
        $this->assertSame('OK', $result);
    }

    #[Test]
    public function itTransformsContainerCommandsRecursively(): void
    {
        $child1 = $this->createMock(Command::class);
        $child2 = $this->createMock(Command::class);

        $container = $this->createMock(ContainerCommand::class);
        $container->method('children')->willReturn([$child1, $child2]);

        $settings = new PrintSettings();
        $settings->add($this->createMock(PrintSetting::class));

        $commandDriver = $this->createMock(CommandDriver::class);
        $commandDriver->method('supports')->willReturn(true);
        $commandDriver->method('encode')
            ->willReturnCallback(
                fn(Command $cmd, callable $children, callable $text) =>
                $cmd instanceof ContainerCommand ? '[' . $children($cmd) . ']' : 'X'
            );

        $printerDriver = new PrinterDriver($this->createMock(TextNormalizerInterface::class), $commandDriver);

        $printerSettings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);
        $printerSettings->setPrintSettings($settings);

        $result = $printerDriver->encode($printerSettings, $container);
        $this->assertSame('[XX]', $result);
    }

    #[Test]
    public function itUsesTextNormalizer(): void
    {
        $command = $this->createMock(Command::class);

        $settings = new PrintSettings();
        $settings->add($this->createMock(PrintSetting::class));

        $normalizer = $this->createMock(TextNormalizerInterface::class);
        $normalizer->expects($this->once())
            ->method('normalize')
            ->with('hello', $this->isInstanceOf(PrinterSettings::class))
            ->willReturn('HELLO');

        $commandDriver = $this->createMock(CommandDriver::class);
        $commandDriver->method('supports')->willReturn(true);
        $commandDriver->method('encode')
            ->willReturnCallback(fn(Command $cmd, callable $children, callable $text) => $text('hello'));

        $printerDriver = new PrinterDriver($normalizer, $commandDriver);

        $printerSettings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);
        $printerSettings->setPrintSettings($settings);

        $result = $printerDriver->encode($printerSettings, $command);
        $this->assertSame('HELLO', $result);
    }

    #[Test]
    public function itThrowsWhenNoSubTransformerSupportsCommand(): void
    {
        $command = $this->createMock(Command::class);

        $settings = new PrintSettings();
        $settings->add($this->createMock(PrintSetting::class));

        $commandDriver = $this->createMock(CommandDriver::class);
        $commandDriver->method('supports')->willReturn(false);

        $printerDriver = new PrinterDriver(
            $this->createMock(TextNormalizerInterface::class),
            $commandDriver
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Unsupported command');

        $printerSettings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);
        $printerSettings->setPrintSettings($settings);

        $printerDriver->encode($printerSettings, $command);
    }
}

