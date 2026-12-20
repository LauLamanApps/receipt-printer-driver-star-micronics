<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\StarMicronics\Driver;

use LauLamanApps\ReceiptPrinter\Application\PrinterFactory;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PrinterDriverModelsTest extends TestCase
{
    #[Test]
    public function itCreatesTheSettingsOfItsModelsByName(): void
    {
        $factory = new PrinterFactory((new PrinterDriverFactory())->create());

        foreach (PrinterModel::cases() as $model) {
            $this->assertEquals(
                (new PrinterSettingsFactory())->create($model, PaperWidth::SMALL),
                $factory->settings($model->value, PaperWidth::SMALL)
            );
        }

        $this->expectException(\RuntimeException::class);
        $factory->settings('mC-Print2', PaperWidth::LARGE);
    }
}
