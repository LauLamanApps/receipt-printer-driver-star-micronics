# Star Micronics Printer Driver

This library contains a printer driver for Star Micronics printers for the `laulamanapps/receipt-printer` package.

## Images from a URL

Printing an `ImageUrl` is off by default, because it makes your server download whatever the URL points to. Turn it on by
passing an `ImageFetcher` (requires `ext-curl`):

```php
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\Image\HttpImageFetcher;

$driver = (new PrinterDriverFactory())->create(new HttpImageFetcher(
    allowedHosts: ['example.com', '*.example.com'], // empty: every public host
));
```

`HttpImageFetcher` only uses http(s), refuses addresses in private networks (`allowPrivateNetworks: true` allows them) and
limits the time (`timeout`, 5 seconds) and size (`maxBytes`, 5 MB). It connects directly, without a proxy. If an image cannot
be downloaded, printing throws a `RuntimeException` and nothing is printed. `data:` URLs always work.

## License

[MIT](LICENSE)
