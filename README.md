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

## Printer status

A Star printer sends its automatic status (ASB) when its state changes: over TCP port
9100, USB, or in a CloudPRNT poll. `AsbStatus` reads it as `PrinterCondition`s of
`laulamanapps/receipt-printer`:

```php
use LauLamanApps\ReceiptPrinter\StarMicronics\Status\AsbStatus;

$status = AsbStatus::fromString('29 a 2a 0 0 8 0 2 0 0 0 0'); // as CloudPRNT sends it

$status?->conditions();               // [Offline, CoverOpen, PaperEmpty]
$status?->isCompulsionSwitchClosed(); // the drawer sensor
```

`fromString()` returns null for a value that is not an automatic status. The bit layout
comes from the STAR Line Mode Command Specifications, 5.2.3 "Automatic Status".

## License

[MIT](LICENSE)
