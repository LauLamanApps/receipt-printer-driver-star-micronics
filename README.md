# Star Micronics Printer Driver

Driver for Star Micronics receipt printers, for
[`laulamanapps/receipt-printer`](https://github.com/LauLamanApps/receipt-printer). It turns a receipt into
StarPRNT commands.

## Installation

```bash
composer require laulamanapps/receipt-printer laulamanapps/receipt-printer-driver-star-micronics
```

`ext-gd` is needed to print images, and `ext-curl` to download them.

## Supported printers

| `PrinterModel` | Paper | Tested |
|---|---|---|
| `MC_PRINT2` (mC-Print2) | `SMALL` (58 mm) | yes |
| `MC_PRINT3` (mC-Print3) | `SMALL`, `LARGE` (80 mm) | no |
| `TSP650_II` (TSP650 II) | `SMALL`, `LARGE` | yes |

What works on which printer is in
[tested printers](https://github.com/LauLamanApps/receipt-printer/blob/main/docs/tested-printers.md).

## Usage

```php
use LauLamanApps\ReceiptPrinter\Application\PrinterFactory;
use LauLamanApps\ReceiptPrinter\Domain\Enum\PaperWidth;
use LauLamanApps\ReceiptPrinter\Domain\ReceiptBuilder;
use LauLamanApps\ReceiptPrinter\StarMicronics\Driver\PrinterDriverFactory;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterModel;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrinterSettingsFactory;

$factory = new PrinterFactory((new PrinterDriverFactory())->create());
$settings = (new PrinterSettingsFactory())->create(PrinterModel::MC_PRINT2, PaperWidth::SMALL);

$factory->socket($settings, '192.168.0.12')->print(
    ReceiptBuilder::create()->text('Hello')->cut()->build()
);
```

`PrinterSettingsFactory` throws when a model does not have the paper width. See the
[core package](https://github.com/LauLamanApps/receipt-printer) for the builder and the transports.

## Characters and code page

Text is sent as it is, except for `€`, which is converted for the code page. A receipt with a `€` selects
`CP_858`; other receipts keep the code page of the printer. Set the code page as a print setting of the
receipt to use another one:

```php
use LauLamanApps\ReceiptPrinter\Domain\Enum\CodePage;
use LauLamanApps\ReceiptPrinter\StarMicronics\PrintSetting\CodePageSetting;

$receipt = ReceiptBuilder::create(new CodePageSetting(CodePage::CP_1252))->text('€ 4.50')->build();
```

`€` is converted for `CP_858` and `CP_1252`. With other code pages it is printed as `E`.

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
