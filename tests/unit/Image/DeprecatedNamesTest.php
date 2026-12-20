<?php

declare(strict_types=1);

namespace Tests\Unit\LauLamanApps\ReceiptPrinter\StarMicronics\Image;

use LauLamanApps\ReceiptPrinter\Infrastructure\Image\HttpImageFetcher;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriver;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\Image\HttpImageFetcher as OldHttpImageFetcher;
use LauLamanApps\ReceiptPrinter\StarMicronics\Image\ImageFetcher as OldImageFetcher;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DeprecatedNamesTest extends TestCase
{
    #[Test]
    #[RunInSeparateProcess]
    #[RequiresPhpExtension('curl')]
    public function theNewClassSatisfiesTheOldType(): void
    {
        // Before anything loads the old name: PHP does not autoload types
        $accepts = static fn (OldImageFetcher $fetcher): OldImageFetcher => $fetcher;

        $this->assertInstanceOf(HttpImageFetcher::class, $accepts(new HttpImageFetcher()));
    }

    #[Test]
    #[RunInSeparateProcess]
    #[RequiresPhpExtension('curl')]
    public function theOldClassStillWorks(): void
    {
        $this->assertInstanceOf(HttpImageFetcher::class, new OldHttpImageFetcher(['example.com']));
    }

    #[Test]
    #[RunInSeparateProcess]
    public function anImplementationOfTheOldInterfaceStillWorks(): void
    {
        $fetcher = new class implements OldImageFetcher {
            public function fetch(string $url): string
            {
                return '';
            }
        };

        $this->assertInstanceOf(PrinterDriver::class, (new PrinterDriverFactory())->create($fetcher));
    }
}
