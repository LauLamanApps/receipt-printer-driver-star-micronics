<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Image;

// Loading the new name also defines the old one.
interface_exists(\LauLamanApps\ReceiptPrinter\Domain\Contract\ImageFetcherInterface::class);

if (false) {
    /** @deprecated since 1.3, use LauLamanApps\ReceiptPrinter\Domain\Contract\ImageFetcherInterface of laulamanapps/receipt-printer. Removed in 2.0. */
    interface ImageFetcher extends \LauLamanApps\ReceiptPrinter\Domain\Contract\ImageFetcherInterface
    {
    }
}
