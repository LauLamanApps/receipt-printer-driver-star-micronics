<?php

declare(strict_types=1);

namespace LauLamanApps\ReceiptPrinter\StarMicronics\Image;

/**
 * Downloads the images of ImageUrl commands.
 */
interface ImageFetcher
{
    /**
     * @return string the contents of the image file
     *
     * @throws \RuntimeException when the URL is not allowed or cannot be downloaded
     */
    public function fetch(string $url): string;
}
