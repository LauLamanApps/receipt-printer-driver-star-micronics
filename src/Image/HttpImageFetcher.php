<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Image;

// Loading the new name also defines the old one.
class_exists(\LauLamanApps\ReceiptPrinter\Infrastructure\Image\HttpImageFetcher::class);

if (false) {
    /** @deprecated since 1.3, use LauLamanApps\ReceiptPrinter\Infrastructure\Image\HttpImageFetcher of laulamanapps/receipt-printer. Removed in 2.0. */
    final class HttpImageFetcher implements ImageFetcher
    {
    }
}
