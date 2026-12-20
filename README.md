# Star Micronics driver for Receipt Printer

Turns a receipt of [`receipt-printer`](https://github.com/LauLamanApps/receipt-printer) into StarPRNT commands, for Star Micronics printers.

**[Full documentation](https://laulamanapps.github.io/receipt-printer/)** · [Star driver](https://laulamanapps.github.io/receipt-printer/star-driver/) · [Tested printers](https://laulamanapps.github.io/receipt-printer/tested-printers/)

## Installation

```bash
composer require laulamanapps/receipt-printer laulamanapps/receipt-printer-driver-star-micronics
```

The `gd` extension is needed to print images, and `curl` to download them.

## Quick reference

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

| `PrinterModel` | Paper | Tested |
|---|---|---|
| `MC_PRINT2` (mC-Print2) | `SMALL` (58 mm) | yes |
| `MC_PRINT3` (mC-Print3) | `SMALL`, `LARGE` (80 mm) | no |
| `TSP650_II` (TSP650 II) | `SMALL`, `LARGE` | yes |

| To | Use |
|---|---|
| [Set the code page](https://laulamanapps.github.io/receipt-printer/star-driver/#characters-and-code-page) | `ReceiptBuilder::create(new CodePageSetting(CodePage::CP_1252))` |
| [Allow images from a URL](https://laulamanapps.github.io/receipt-printer/star-driver/#images-from-a-url), off by default | `(new PrinterDriverFactory())->create(new HttpImageFetcher(['example.com']))` |
| [Read the status of a printer](https://laulamanapps.github.io/receipt-printer/star-driver/#printer-status) | `AsbStatus::fromString($status)?->conditions()` |

## Tests

```bash
composer install
composer test
```

## License

[MIT](LICENSE)
